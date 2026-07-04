<?php

use App\Domain\Orders\Exceptions\DeliverySlotFullException;
use App\Domain\Orders\Services\OrderCreationService;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\DeliverySlot;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function slotCheckoutAddress(): array
{
    return ['name' => 'Jane Doe', 'line1' => '1 MG Road', 'city' => 'Mumbai', 'state' => 'Maharashtra', 'state_code' => '27', 'pincode' => '400001'];
}

test('booking a delivery slot at checkout increments its booked_count', function () {
    $product = Product::factory()->create();
    $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'price_paise' => 50000]);
    InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 5, 'reserved' => 0]);
    $cart = Cart::factory()->create();
    CartItem::factory()->create(['cart_id' => $cart->id, 'product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price_paise' => 1]);
    $slot = DeliverySlot::factory()->create(['capacity' => 2, 'booked_count' => 0]);

    $order = app(OrderCreationService::class)->createFromCart(
        cart: $cart->fresh(),
        email: 'guest@example.com',
        billingAddress: slotCheckoutAddress(),
        shippingAddress: slotCheckoutAddress(),
        deliverySlot: $slot,
    );

    expect($order->delivery_slot_id)->toBe($slot->id)
        ->and($slot->fresh()->booked_count)->toBe(1);
});

test('booking a full delivery slot throws and rolls back the order', function () {
    $product = Product::factory()->create();
    $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'price_paise' => 50000]);
    InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 5, 'reserved' => 0]);
    $cart = Cart::factory()->create();
    CartItem::factory()->create(['cart_id' => $cart->id, 'product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price_paise' => 1]);
    $slot = DeliverySlot::factory()->create(['capacity' => 1, 'booked_count' => 1]);

    expect(fn () => app(OrderCreationService::class)->createFromCart(
        cart: $cart->fresh(),
        email: 'guest@example.com',
        billingAddress: slotCheckoutAddress(),
        shippingAddress: slotCheckoutAddress(),
        deliverySlot: $slot,
    ))->toThrow(DeliverySlotFullException::class);

    expect(Order::count())->toBe(0)
        ->and($slot->fresh()->booked_count)->toBe(1);
});
