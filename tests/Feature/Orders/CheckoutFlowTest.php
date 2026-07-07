<?php

use App\Domain\Orders\Services\CheckoutService;
use App\Domain\Payments\Callbacks\PaymentCallbackIngestor;
use App\Domain\Payments\Drivers\FakeGatewayDriver;
use App\Domain\Payments\Services\PaymentInitiationService;
use App\Domain\Payments\StateMachine\PaymentStateMachine;
use App\Domain\Wallet\Services\WalletService;
use App\Enums\ActorType;
use App\Enums\OrderStatus;
use App\Enums\PaymentCallbackDirection;
use App\Enums\PaymentState;
use App\Enums\StockReservationStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\DownloadableFile;
use App\Models\DownloadPermission;
use App\Models\HsnCode;
use App\Models\InventoryItem;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Models\ShippingZonePincode;
use App\Models\StockReservation;
use App\Models\TaxClass;
use App\Models\TaxZone;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function checkoutAddress(): array
{
    return ['name' => 'Jane Doe', 'line1' => '1 MG Road', 'city' => 'Mumbai', 'state' => 'Maharashtra', 'state_code' => '27', 'pincode' => '400001'];
}

function setUpCheckoutFixtures(): array
{
    TaxZone::factory()->create(['state_code' => '27']);
    $taxClass = TaxClass::factory()->create(['name' => 'Standard', 'slug' => 'standard']);
    $hsn = HsnCode::factory()->create(['gst_rate_bps' => 1800]);
    $product = Product::factory()->create(['hsn_code_id' => $hsn->id, 'tax_class_id' => $taxClass->id, 'is_downloadable' => true]);
    $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'price_paise' => 100000]);
    $inventory = InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 10, 'reserved' => 0]);
    DownloadableFile::factory()->create(['product_id' => $product->id]);

    $zone = ShippingZone::factory()->create(['strategy' => 'flat']);
    ShippingZonePincode::factory()->create(['shipping_zone_id' => $zone->id, 'pincode_start' => '400000', 'pincode_end' => '400999']);
    ShippingRate::factory()->create(['shipping_zone_id' => $zone->id, 'rate_paise' => 5000]);

    $user = User::factory()->create();
    $cart = Cart::factory()->create(['user_id' => $user->id]);
    CartItem::factory()->create(['cart_id' => $cart->id, 'product_variant_id' => $variant->id, 'quantity' => 2, 'unit_price_paise' => 1]);

    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);

    return compact('user', 'cart', 'variant', 'inventory', 'gateway');
}

test('checkout reserves stock and creates an awaiting-payment order with an initiated payment', function () {
    ['user' => $user, 'cart' => $cart, 'variant' => $variant, 'inventory' => $inventory, 'gateway' => $gateway] = setUpCheckoutFixtures();

    $order = app(CheckoutService::class)->checkout(
        cart: $cart->fresh(),
        email: $user->email,
        billingAddress: checkoutAddress(),
        shippingAddress: checkoutAddress(),
        gateway: $gateway,
    );

    expect($order->status)->toBe(OrderStatus::AwaitingPayment)
        ->and($order->payments)->toHaveCount(1)
        ->and($order->payments->first()->state)->toBe(PaymentState::Processing)
        ->and($inventory->fresh()->reserved)->toBe(2)
        ->and(StockReservation::where('order_id', $order->id)->first()->status)->toBe(StockReservationStatus::Active);
});

test('a successful webhook drives the order to paid, commits stock, and grants a download', function () {
    ['user' => $user, 'cart' => $cart, 'variant' => $variant, 'inventory' => $inventory, 'gateway' => $gateway] = setUpCheckoutFixtures();

    $order = app(CheckoutService::class)->checkout(
        cart: $cart->fresh(),
        email: $user->email,
        billingAddress: checkoutAddress(),
        shippingAddress: checkoutAddress(),
        gateway: $gateway,
    );
    $payment = $order->payments->first();

    $payload = (new FakeGatewayDriver($gateway))->simulateWebhookPayload($payment, 'success');
    app(PaymentCallbackIngestor::class)->ingest(
        $gateway,
        PaymentCallbackDirection::Webhook,
        $payload['headers'],
        $payload['body'],
        $payload['signature'],
        '127.0.0.1'
    );

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Paid)
        ->and($order->paid_total_paise->paise())->toBe($payment->fresh()->amount_paise->paise())
        ->and($inventory->fresh()->on_hand)->toBe(8)
        ->and($inventory->fresh()->reserved)->toBe(0)
        ->and(StockReservation::where('order_id', $order->id)->first()->status)->toBe(StockReservationStatus::Committed)
        ->and(DownloadPermission::where('order_id', $order->id)->exists())->toBeTrue()
        ->and($order->events()->count())->toBeGreaterThanOrEqual(2);
});

test('a failed attempt keeps the reservation intact so a retry payment still succeeds', function () {
    ['user' => $user, 'cart' => $cart, 'variant' => $variant, 'inventory' => $inventory, 'gateway' => $gateway] = setUpCheckoutFixtures();

    $order = app(CheckoutService::class)->checkout(
        cart: $cart->fresh(),
        email: $user->email,
        billingAddress: checkoutAddress(),
        shippingAddress: checkoutAddress(),
        gateway: $gateway,
    );
    $firstPayment = $order->payments->first();
    $firstPayment->update(['meta' => ['fake_scenario' => 'failure']]);

    $payload = (new FakeGatewayDriver($gateway))->simulateWebhookPayload($firstPayment, 'failure');
    app(PaymentCallbackIngestor::class)->ingest(
        $gateway,
        PaymentCallbackDirection::Webhook,
        $payload['headers'],
        $payload['body'],
        $payload['signature'],
        '127.0.0.1'
    );

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::AwaitingPayment)
        ->and($inventory->fresh()->reserved)->toBe(2)
        ->and(StockReservation::where('order_id', $order->id)->first()->status)->toBe(StockReservationStatus::Active);

    $secondPayment = app(PaymentInitiationService::class)->initiate($order, $gateway, $order->grand_total_paise);
    app(PaymentStateMachine::class)->transition(
        $secondPayment, PaymentState::Processing, ActorType::System, null, 'awaiting_confirmation'
    );
    $payload = (new FakeGatewayDriver($gateway))->simulateWebhookPayload($secondPayment, 'success');
    app(PaymentCallbackIngestor::class)->ingest(
        $gateway,
        PaymentCallbackDirection::Webhook,
        $payload['headers'],
        $payload['body'],
        $payload['signature'],
        '127.0.0.1'
    );

    expect($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and($inventory->fresh()->on_hand)->toBe(8);
});

test('checkout applies store credit and charges the card only the remainder', function () {
    ['user' => $user, 'cart' => $cart, 'gateway' => $gateway] = setUpCheckoutFixtures();
    Wallet::factory()->create(['user_id' => $user->id, 'balance_paise' => 50000]);

    // grand total = (2 * 100000) + 18% GST 36000 + shipping 5000 = 241000
    $order = app(CheckoutService::class)->checkout(
        cart: $cart->fresh(),
        email: $user->email,
        billingAddress: checkoutAddress(),
        shippingAddress: checkoutAddress(),
        gateway: $gateway,
        useStoreCredit: true,
    );

    expect($order->status)->toBe(OrderStatus::AwaitingPayment)
        ->and($order->grand_total_paise->paise())->toBe(191000)
        ->and($order->payments)->toHaveCount(1)
        ->and($order->payments->first()->amount_paise->paise())->toBe(191000)
        ->and($order->fees()->where('name', 'Store credit applied')->first()->amount_paise->paise())->toBe(-50000)
        ->and(app(WalletService::class)->balanceFor($user)->paise())->toBe(0);
});

test('checkout fully covered by store credit settles paid with no gateway payment', function () {
    ['user' => $user, 'cart' => $cart, 'inventory' => $inventory, 'gateway' => $gateway] = setUpCheckoutFixtures();
    Wallet::factory()->create(['user_id' => $user->id, 'balance_paise' => 300000]);

    $order = app(CheckoutService::class)->checkout(
        cart: $cart->fresh(),
        email: $user->email,
        billingAddress: checkoutAddress(),
        shippingAddress: checkoutAddress(),
        gateway: $gateway,
        useStoreCredit: true,
    );

    expect($order->status)->toBe(OrderStatus::Paid)
        ->and($order->payments)->toHaveCount(0)
        ->and($order->grand_total_paise->paise())->toBe(0)
        // fulfilment ran exactly as a card payment would: stock committed, download granted
        ->and($inventory->fresh()->on_hand)->toBe(8)
        ->and($inventory->fresh()->reserved)->toBe(0)
        ->and(StockReservation::where('order_id', $order->id)->first()->status)->toBe(StockReservationStatus::Committed)
        ->and(DownloadPermission::where('order_id', $order->id)->exists())->toBeTrue()
        // 241000 charged from a 300000 balance leaves 59000
        ->and(app(WalletService::class)->balanceFor($user)->paise())->toBe(59000);
});

test('checkout leaves store credit untouched when the shopper opts out', function () {
    ['user' => $user, 'cart' => $cart, 'gateway' => $gateway] = setUpCheckoutFixtures();
    Wallet::factory()->create(['user_id' => $user->id, 'balance_paise' => 50000]);

    $order = app(CheckoutService::class)->checkout(
        cart: $cart->fresh(),
        email: $user->email,
        billingAddress: checkoutAddress(),
        shippingAddress: checkoutAddress(),
        gateway: $gateway,
        useStoreCredit: false,
    );

    expect($order->grand_total_paise->paise())->toBe(241000)
        ->and($order->payments->first()->amount_paise->paise())->toBe(241000)
        ->and(app(WalletService::class)->balanceFor($user)->paise())->toBe(50000);
});
