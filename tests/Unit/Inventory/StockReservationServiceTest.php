<?php

use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Inventory\Services\StockReservationService;
use App\Enums\StockReservationStatus;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\StockReservation;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function reservationService(): StockReservationService
{
    return app(StockReservationService::class);
}

test('reserve holds stock and logs a reservation movement', function () {
    $variant = ProductVariant::factory()->create();
    $inventory = InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 10, 'reserved' => 0]);
    $order = Order::factory()->create();
    OrderItem::factory()->create(['order_id' => $order->id, 'product_variant_id' => $variant->id, 'quantity' => 3]);

    reservationService()->reserve($order);

    expect($inventory->fresh()->reserved)->toBe(3)
        ->and($inventory->fresh()->available())->toBe(7)
        ->and(StockReservation::where('order_id', $order->id)->first()->status)->toBe(StockReservationStatus::Active)
        ->and($inventory->movements()->where('type', 'reservation')->first()->quantity)->toBe(-3);
});

test('reserve throws when stock is insufficient and not backorderable', function () {
    $variant = ProductVariant::factory()->create();
    InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 2, 'reserved' => 0, 'backorderable' => false]);
    $order = Order::factory()->create();
    OrderItem::factory()->create(['order_id' => $order->id, 'product_variant_id' => $variant->id, 'quantity' => 5]);

    expect(fn () => reservationService()->reserve($order))->toThrow(InsufficientStockException::class);
    expect(StockReservation::where('order_id', $order->id)->count())->toBe(0);
});

test('reserve allows oversell when the item is backorderable', function () {
    $variant = ProductVariant::factory()->create();
    $inventory = InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 1, 'reserved' => 0, 'backorderable' => true]);
    $order = Order::factory()->create();
    OrderItem::factory()->create(['order_id' => $order->id, 'product_variant_id' => $variant->id, 'quantity' => 5]);

    reservationService()->reserve($order);

    expect($inventory->fresh()->reserved)->toBe(5);
});

test('commit converts an active reservation into a sale, reducing on_hand and reserved', function () {
    $variant = ProductVariant::factory()->create();
    $inventory = InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 10, 'reserved' => 0]);
    $order = Order::factory()->create();
    OrderItem::factory()->create(['order_id' => $order->id, 'product_variant_id' => $variant->id, 'quantity' => 4]);

    $service = reservationService();
    $service->reserve($order);
    $service->commit($order);

    expect($inventory->fresh()->on_hand)->toBe(6)
        ->and($inventory->fresh()->reserved)->toBe(0)
        ->and(StockReservation::where('order_id', $order->id)->first()->status)->toBe(StockReservationStatus::Committed);
});

test('commit still decrements on_hand for a reservation that already expired', function () {
    $variant = ProductVariant::factory()->create();
    $inventory = InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 10, 'reserved' => 4]);
    $order = Order::factory()->create();
    StockReservation::factory()->create([
        'inventory_item_id' => $inventory->id,
        'order_id' => $order->id,
        'quantity' => 4,
        'status' => 'expired',
    ]);

    reservationService()->commit($order);

    expect($inventory->fresh()->on_hand)->toBe(6)
        // reserved was already decremented back when the reservation expired — untouched here
        ->and($inventory->fresh()->reserved)->toBe(4);
});

test('release frees held stock and is idempotent', function () {
    $variant = ProductVariant::factory()->create();
    $inventory = InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 10, 'reserved' => 0]);
    $order = Order::factory()->create();
    OrderItem::factory()->create(['order_id' => $order->id, 'product_variant_id' => $variant->id, 'quantity' => 4]);

    $service = reservationService();
    $service->reserve($order);
    $service->release($order, 'checkout_abandoned');
    $service->release($order, 'checkout_abandoned');

    expect($inventory->fresh()->reserved)->toBe(0)
        ->and(StockReservation::where('order_id', $order->id)->first()->status)->toBe(StockReservationStatus::Released);
});

test('restock returns refunded units to on_hand', function () {
    $variant = ProductVariant::factory()->create();
    $inventory = InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 5, 'reserved' => 0]);
    $item = OrderItem::factory()->create(['product_variant_id' => $variant->id, 'quantity' => 2]);

    reservationService()->restock($item, 2, 'refund');

    expect($inventory->fresh()->on_hand)->toBe(7)
        ->and($inventory->movements()->where('type', 'return')->first()->quantity)->toBe(2);
});
