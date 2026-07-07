<?php

use App\Domain\Orders\Exceptions\OrderAlreadyPaidException;
use App\Domain\Orders\Services\OrderCancellationService;
use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\DeliverySlot;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\StockReservation;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('cancelling a pending order releases stock and a booked delivery slot', function () {
    $variant = ProductVariant::factory()->create();
    $inventory = InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 10, 'reserved' => 2]);
    $slot = DeliverySlot::factory()->create(['capacity' => 5, 'booked_count' => 1]);
    $order = Order::factory()->create(['status' => 'awaiting_payment', 'delivery_slot_id' => $slot->id]);
    OrderItem::factory()->create(['order_id' => $order->id, 'product_variant_id' => $variant->id, 'quantity' => 2]);
    StockReservation::factory()->create(['inventory_item_id' => $inventory->id, 'order_id' => $order->id, 'quantity' => 2, 'status' => 'active']);

    $cancelled = app(OrderCancellationService::class)->cancel($order, 'customer requested cancellation');

    expect($cancelled->status)->toBe(OrderStatus::Cancelled)
        ->and($cancelled->cancelled_at)->not->toBeNull()
        ->and($inventory->fresh()->reserved)->toBe(0)
        ->and($slot->fresh()->booked_count)->toBe(0)
        ->and($order->events()->where('type', 'status_change')->exists())->toBeTrue()
        ->and($order->notes()->exists())->toBeTrue();
});

test('cancelling an order hands its coupon redemption back', function () {
    $coupon = Coupon::factory()->create(['used_count' => 1]);
    $order = Order::factory()->create(['status' => 'awaiting_payment', 'coupon_id' => $coupon->id]);
    CouponRedemption::create([
        'coupon_id' => $coupon->id,
        'user_id' => $order->user_id,
        'order_id' => $order->id,
        'discount_paise' => 10000,
        'redeemed_at' => now(),
    ]);

    app(OrderCancellationService::class)->cancel($order, 'changed my mind');

    expect($coupon->fresh()->used_count)->toBe(0)
        ->and(CouponRedemption::where('order_id', $order->id)->exists())->toBeFalse();
});

test('cancelling an already-paid order throws', function () {
    $order = Order::factory()->create(['status' => 'paid']);
    Payment::factory()->create(['order_id' => $order->id, 'state' => 'paid']);

    expect(fn () => app(OrderCancellationService::class)->cancel($order, 'too late'))
        ->toThrow(OrderAlreadyPaidException::class);
});
