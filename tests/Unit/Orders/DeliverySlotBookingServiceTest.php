<?php

use App\Domain\Orders\Exceptions\DeliverySlotFullException;
use App\Domain\Orders\Services\DeliverySlotBookingService;
use App\Models\DeliverySlot;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('booking a slot with spare capacity increments the booked count', function () {
    $slot = DeliverySlot::factory()->create(['capacity' => 5, 'booked_count' => 2]);

    app(DeliverySlotBookingService::class)->book($slot);

    expect($slot->fresh()->booked_count)->toBe(3);
});

test('booking a full slot throws and does not overbook', function () {
    $slot = DeliverySlot::factory()->create(['capacity' => 3, 'booked_count' => 3]);

    expect(fn () => app(DeliverySlotBookingService::class)->book($slot))
        ->toThrow(DeliverySlotFullException::class);

    expect($slot->fresh()->booked_count)->toBe(3);
});

test('releasing a slot frees a booking', function () {
    $slot = DeliverySlot::factory()->create(['capacity' => 5, 'booked_count' => 2]);

    app(DeliverySlotBookingService::class)->release($slot);

    expect($slot->fresh()->booked_count)->toBe(1);
});

test('book then release returns to the original count', function () {
    $slot = DeliverySlot::factory()->create(['capacity' => 5, 'booked_count' => 1]);
    $service = app(DeliverySlotBookingService::class);

    $service->book($slot);
    $service->release($slot);

    expect($slot->fresh()->booked_count)->toBe(1);
});
