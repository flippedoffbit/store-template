<?php

use App\Domain\Orders\Services\OrderCreationService;
use App\Enums\CartStatus;
use App\Enums\OrderCreatedVia;
use App\Enums\OrderStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\HsnCode;
use App\Models\InventoryItem;
use App\Models\PickupLocation;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Models\ShippingZonePincode;
use App\Models\TaxClass;
use App\Models\TaxZone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function billingAddress(): array
{
    return ['name' => 'Jane Doe', 'line1' => '1 MG Road', 'city' => 'Mumbai', 'state' => 'Maharashtra', 'state_code' => '27', 'pincode' => '400001'];
}

test('creates an order from a cart with mapped totals, snapshots, and a stock reservation', function () {
    TaxZone::factory()->create(['state_code' => '27']);
    $taxClass = TaxClass::factory()->create(['name' => 'Standard', 'slug' => 'standard']);
    $hsn = HsnCode::factory()->create(['gst_rate_bps' => 1800]);
    $product = Product::factory()->create(['hsn_code_id' => $hsn->id, 'tax_class_id' => $taxClass->id]);
    $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'price_paise' => 100000]);
    InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 10, 'reserved' => 0]);

    $zone = ShippingZone::factory()->create(['strategy' => 'flat']);
    ShippingZonePincode::factory()->create(['shipping_zone_id' => $zone->id, 'pincode_start' => '400000', 'pincode_end' => '400999']);
    ShippingRate::factory()->create(['shipping_zone_id' => $zone->id, 'rate_paise' => 5000]);

    $user = User::factory()->create();
    $cart = Cart::factory()->create(['user_id' => $user->id, 'currency' => 'INR']);
    CartItem::factory()->create(['cart_id' => $cart->id, 'product_variant_id' => $variant->id, 'quantity' => 2, 'unit_price_paise' => 1]);

    $order = app(OrderCreationService::class)->createFromCart(
        cart: $cart->fresh(),
        email: $user->email,
        billingAddress: billingAddress(),
        shippingAddress: billingAddress(),
    );

    // subtotal = 200000, 18% GST intra-state -> 18000 (9000 CGST + 9000 SGST), shipping flat 5000
    expect($order->status)->toBe(OrderStatus::Pending)
        ->and($order->created_via)->toBe(OrderCreatedVia::Storefront)
        ->and($order->items_subtotal_paise->paise())->toBe(200000)
        ->and($order->tax_total_paise->paise())->toBe(36000)
        ->and($order->shipping_total_paise->paise())->toBe(5000)
        ->and($order->grand_total_paise->paise())->toBe(241000)
        ->and($order->items)->toHaveCount(1);

    $item = $order->items->first();
    expect($item->product_variant_id)->toBe($variant->id)
        ->and($item->sku)->toBe($variant->sku)
        ->and($item->quantity)->toBe(2)
        ->and($item->hsn_code)->toBe($hsn->code)
        ->and($order->addresses)->toHaveCount(2);

    expect($cart->fresh()->status)->toBe(CartStatus::Converted)
        ->and(InventoryItem::where('product_variant_id', $variant->id)->first()->reserved)->toBe(2)
        ->and($order->events()->where('type', 'placed')->exists())->toBeTrue();
});

test('applying a coupon records a redemption and increments its used_count', function () {
    $product = Product::factory()->create();
    $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'price_paise' => 100000]);
    InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 10, 'reserved' => 0]);

    $user = User::factory()->create();
    $coupon = Coupon::factory()->create(['type' => 'percentage', 'value' => 1000, 'applies_to' => 'cart', 'used_count' => 0]);
    $cart = Cart::factory()->create(['user_id' => $user->id, 'currency' => 'INR', 'coupon_id' => $coupon->id]);
    CartItem::factory()->create(['cart_id' => $cart->id, 'product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price_paise' => 1]);

    $order = app(OrderCreationService::class)->createFromCart(
        cart: $cart->fresh(),
        email: $user->email,
        billingAddress: billingAddress(),
        pickupLocation: PickupLocation::factory()->create(),
    );

    $redemption = CouponRedemption::where('order_id', $order->id)->first();

    expect($coupon->fresh()->used_count)->toBe(1)
        ->and($redemption)->not->toBeNull()
        ->and($redemption->user_id)->toBe($user->id)
        ->and($redemption->discount_paise->paise())->toBe(10000);
});

test('a pickup order needs no shipping address and carries no shipping cost', function () {
    $product = Product::factory()->create();
    $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'price_paise' => 50000]);
    InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 5, 'reserved' => 0]);

    $cart = Cart::factory()->create();
    CartItem::factory()->create(['cart_id' => $cart->id, 'product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price_paise' => 1]);

    $pickup = PickupLocation::factory()->create();

    $order = app(OrderCreationService::class)->createFromCart(
        cart: $cart->fresh(),
        email: 'guest@example.com',
        billingAddress: billingAddress(),
        shippingAddress: null,
        pickupLocation: $pickup,
    );

    expect($order->shipping_total_paise->paise())->toBe(0)
        ->and($order->pickup_location_id)->toBe($pickup->id)
        ->and($order->shipping_method)->toContain($pickup->name)
        ->and($order->addresses)->toHaveCount(1);
});

test('throws when neither a shipping address nor a pickup location is given', function () {
    $cart = Cart::factory()->create();

    expect(fn () => app(OrderCreationService::class)->createFromCart(
        cart: $cart,
        email: 'guest@example.com',
        billingAddress: billingAddress(),
        shippingAddress: null,
    ))->toThrow(InvalidArgumentException::class);
});
