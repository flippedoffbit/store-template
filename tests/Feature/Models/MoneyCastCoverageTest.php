<?php

use App\Models\Coupon;
use App\Models\GiftCard;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Refund;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Models\Wallet;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('product variant price columns cast to Money and round-trip', function () {
    $variant = ProductVariant::factory()->create([
        'price_paise' => 150000,
        'compare_at_price_paise' => 199900,
    ]);

    expect($variant->price_paise)->toBeInstanceOf(Money::class)
        ->and($variant->price_paise->paise())->toBe(150000)
        ->and($variant->compare_at_price_paise->format())->toBe("\u{20b9}1,999.00");

    $variant->price_paise = Money::ofPaise(120000);
    $variant->save();

    expect($variant->fresh()->price_paise->paise())->toBe(120000);
});

test('product min/max price columns cast to Money', function () {
    $product = Product::factory()->create([
        'min_price_paise' => 50000,
        'max_price_paise' => 150000,
    ]);

    expect($product->min_price_paise)->toBeInstanceOf(Money::class)
        ->and($product->max_price_paise->paise())->toBe(150000);
});

test('order total columns cast to Money', function () {
    $order = Order::factory()->create([
        'items_subtotal_paise' => 200000,
        'tax_total_paise' => 36000,
        'shipping_total_paise' => 6900,
        'grand_total_paise' => 242900,
    ]);

    expect($order->items_subtotal_paise->paise())->toBe(200000)
        ->and($order->tax_total_paise->add($order->shipping_total_paise)->paise())->toBe(42900)
        ->and($order->grand_total_paise->paise())->toBe(242900);
});

test('order item tax breakdown columns cast to Money', function () {
    $item = OrderItem::factory()->create([
        'unit_price_paise' => 100000,
        'quantity' => 2,
        'cgst_paise' => 9000,
        'sgst_paise' => 9000,
        'igst_paise' => 0,
    ]);

    expect($item->cgst_paise->add($item->sgst_paise)->paise())->toBe(18000)
        ->and($item->igst_paise->isZero())->toBeTrue();
});

test('payment amount and fee columns cast to Money', function () {
    $gateway = PaymentGateway::factory()->create();
    $payment = Payment::factory()->create([
        'payment_gateway_id' => $gateway->id,
        'amount_paise' => 242900,
        'fee_paise' => 500,
    ]);

    expect($payment->amount_paise->subtract($payment->fee_paise)->paise())->toBe(242400);
});

test('refund amount casts to Money', function () {
    $order = Order::factory()->create();
    $gateway = PaymentGateway::factory()->create();
    $payment = Payment::factory()->create(['order_id' => $order->id, 'payment_gateway_id' => $gateway->id, 'state' => 'paid']);

    $refund = Refund::create([
        'payment_id' => $payment->id,
        'order_id' => $order->id,
        'amount_paise' => 50000,
        'state' => 'requested',
        'idempotency_key' => (string) Str::ulid(),
    ]);

    expect($refund->amount_paise)->toBeInstanceOf(Money::class)
        ->and($refund->amount_paise->paise())->toBe(50000);
});

test('wallet balance casts to Money and supports arithmetic', function () {
    $wallet = Wallet::factory()->create(['balance_paise' => 10000]);

    $newBalance = $wallet->balance_paise->add(Money::ofPaise(2500));
    $wallet->balance_paise = $newBalance;
    $wallet->save();

    expect($wallet->fresh()->balance_paise->paise())->toBe(12500);
});

test('gift card balance columns cast to Money', function () {
    $giftCard = GiftCard::factory()->create([
        'initial_balance_paise' => 100000,
        'balance_paise' => 75000,
    ]);

    expect($giftCard->balance_paise->lessThan($giftCard->initial_balance_paise))->toBeTrue();
});

test('shipping rate and free-shipping threshold columns cast to Money', function () {
    $zone = ShippingZone::factory()->create(['free_shipping_threshold_paise' => 200000]);
    $rate = ShippingRate::factory()->create(['shipping_zone_id' => $zone->id, 'rate_paise' => 6900]);

    expect($zone->free_shipping_threshold_paise->paise())->toBe(200000)
        ->and($rate->rate_paise->paise())->toBe(6900);
});

test('coupon fixed-value amounts are stored as plain paise integers, not Money-cast', function () {
    $coupon = Coupon::factory()->create(['type' => 'fixed', 'value' => 50000]);

    expect($coupon->value)->toBe(50000);
});
