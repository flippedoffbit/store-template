<?php

use App\Domain\Inventory\Services\StockReservationService;
use App\Enums\StockReservationStatus;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\StockReservation;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('expires active reservations past their expiry, freeing the hold', function () {
    $inventory = InventoryItem::factory()->create(['on_hand' => 10, 'reserved' => 4]);
    $order = Order::factory()->create(['status' => 'awaiting_payment']);
    $reservation = StockReservation::factory()->create([
        'inventory_item_id' => $inventory->id,
        'order_id' => $order->id,
        'quantity' => 4,
        'status' => 'active',
        'expires_at' => now()->subMinute(),
    ]);

    $this->artisan('inventory:release-expired-reservations')->assertExitCode(0);

    // The sweep frees the held units but marks the reservation Expired (not
    // Released) so a late-resolving payment can still commit it — see below.
    expect($inventory->fresh()->reserved)->toBe(0)
        ->and($reservation->fresh()->status)->toBe(StockReservationStatus::Expired);
});

test('a payment that resolves after the reservation is swept still decrements on_hand', function () {
    $inventory = InventoryItem::factory()->create(['on_hand' => 10, 'reserved' => 4]);
    $order = Order::factory()->create(['status' => 'awaiting_payment']);
    StockReservation::factory()->create([
        'inventory_item_id' => $inventory->id,
        'order_id' => $order->id,
        'quantity' => 4,
        'status' => 'active',
        'expires_at' => now()->subMinute(),
    ]);

    // TTL sweep runs first (order not yet paid) → reservation Expired, hold freed.
    $this->artisan('inventory:release-expired-reservations')->assertExitCode(0);

    // Slow gateway resolves afterwards; the sale must still leave on_hand.
    app(StockReservationService::class)->commit($order->fresh());

    expect($inventory->fresh()->on_hand)->toBe(6)
        ->and($inventory->fresh()->reserved)->toBe(0);
});

test('leaves reservations that have not expired yet alone', function () {
    $inventory = InventoryItem::factory()->create(['on_hand' => 10, 'reserved' => 2]);
    $order = Order::factory()->create(['status' => 'awaiting_payment']);
    $reservation = StockReservation::factory()->create([
        'inventory_item_id' => $inventory->id,
        'order_id' => $order->id,
        'quantity' => 2,
        'status' => 'active',
        'expires_at' => now()->addMinutes(10),
    ]);

    $this->artisan('inventory:release-expired-reservations');

    expect($inventory->fresh()->reserved)->toBe(2)
        ->and($reservation->fresh()->status)->toBe(StockReservationStatus::Active);
});

test('does not release stock for an order that has already been paid', function () {
    $inventory = InventoryItem::factory()->create(['on_hand' => 10, 'reserved' => 2]);
    $order = Order::factory()->create(['status' => 'paid']);
    Payment::factory()->create(['order_id' => $order->id, 'state' => 'paid']);
    $reservation = StockReservation::factory()->create([
        'inventory_item_id' => $inventory->id,
        'order_id' => $order->id,
        'quantity' => 2,
        'status' => 'active',
        'expires_at' => now()->subMinute(),
    ]);

    $this->artisan('inventory:release-expired-reservations');

    expect($inventory->fresh()->reserved)->toBe(2)
        ->and($reservation->fresh()->status)->toBe(StockReservationStatus::Active);
});
