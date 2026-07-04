<?php

use App\Domain\Storefront\Services\CartResolver;
use App\Enums\OrderStatus;
use App\Livewire\Storefront\Checkout;
use App\Livewire\Storefront\OrderConfirmation;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\HsnCode;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Models\ShippingZonePincode;
use App\Models\TaxClass;
use App\Models\TaxZone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/**
 * Fixture mirrors tests/Feature/Orders/CheckoutFlowTest.php but drives the
 * flow through the storefront Livewire::Checkout component instead of
 * calling CheckoutService directly, as a guest (no authenticated user).
 */
function storefrontCheckoutFixture(): array
{
    TaxZone::factory()->create(['state_code' => '27']);
    $taxClass = TaxClass::factory()->create(['name' => 'Standard', 'slug' => 'standard']);
    $hsn = HsnCode::factory()->create(['gst_rate_bps' => 1800]);
    $product = Product::factory()->create(['hsn_code_id' => $hsn->id, 'tax_class_id' => $taxClass->id]);
    $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'price_paise' => 100000]);
    $inventory = InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 10, 'reserved' => 0]);

    $zone = ShippingZone::factory()->create(['strategy' => 'flat']);
    ShippingZonePincode::factory()->create(['shipping_zone_id' => $zone->id, 'pincode_start' => '400000', 'pincode_end' => '400999']);
    ShippingRate::factory()->create(['shipping_zone_id' => $zone->id, 'rate_paise' => 5000]);

    $guestToken = 'guest-checkout-token';
    $cart = Cart::factory()->create(['user_id' => null, 'session_token' => $guestToken, 'status' => 'active']);
    CartItem::factory()->create(['cart_id' => $cart->id, 'product_variant_id' => $variant->id, 'quantity' => 2, 'unit_price_paise' => 1]);

    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);

    return compact('cart', 'variant', 'inventory', 'gateway', 'guestToken');
}

function fillStorefrontCheckoutAddress($test): void
{
    $test
        ->set('email', 'guest@example.com')
        ->set('phone', '9999999999')
        ->set('billingName', 'Jane Doe')
        ->set('billingLine1', '1 MG Road')
        ->set('billingCity', 'Mumbai')
        ->set('billingState', 'Maharashtra')
        ->set('billingStateCode', '27')
        ->set('billingPincode', '400001')
        ->set('shipToBillingAddress', true);
}

test('a guest can complete checkout end-to-end through the Livewire component', function () {
    ['cart' => $cart, 'variant' => $variant, 'inventory' => $inventory, 'gateway' => $gateway, 'guestToken' => $guestToken] = storefrontCheckoutFixture();

    $test = Livewire::withCookie(CartResolver::COOKIE_NAME, $guestToken)->test(Checkout::class);

    fillStorefrontCheckoutAddress($test);

    $test->call('goToStep', 2)
        ->assertSet('step', 2)
        ->set('paymentGatewayId', $gateway->id)
        ->call('goToStep', 3)
        ->assertSet('step', 3)
        ->call('placeOrder')
        ->assertRedirect();

    $order = Order::query()->where('email', 'guest@example.com')->latest('id')->first();

    expect($order)->not->toBeNull()
        ->and($order->status)->toBe(OrderStatus::AwaitingPayment)
        ->and($order->grand_total_paise->paise())->toBeGreaterThan(0)
        ->and($order->items)->toHaveCount(1)
        ->and($order->payments)->toHaveCount(1);

    // Subtotal is 2 * price resolved via PriceResolver (the variant's own
    // price_paise, since no price list/tier applies), not the stale
    // cart-item snapshot of 1 paise used only to seed the unique cart line.
    expect($order->items_subtotal_paise->paise())->toBe($variant->price_paise->paise() * 2);

    expect($inventory->fresh()->reserved)->toBe(2);

    Livewire::test(OrderConfirmation::class, ['order' => $order])
        ->assertSee($order->number)
        ->assertSee("We're confirming your payment");
});

test('checkout redirects to the cart page when the cart is empty', function () {
    $guestToken = 'empty-cart-token';
    Cart::factory()->create(['user_id' => null, 'session_token' => $guestToken, 'status' => 'active']);

    Livewire::withCookie(CartResolver::COOKIE_NAME, $guestToken)
        ->test(Checkout::class)
        ->assertRedirect(route('cart'));
});

test('placing an order without required address fields fails validation', function () {
    ['guestToken' => $guestToken] = storefrontCheckoutFixture();

    Livewire::withCookie(CartResolver::COOKIE_NAME, $guestToken)
        ->test(Checkout::class)
        ->set('email', 'not-an-email')
        ->call('goToStep', 2)
        ->assertHasErrors(['email']);
});
