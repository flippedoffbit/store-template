<?php

namespace App\Domain\Orders\Services;

use App\Domain\Orders\Exceptions\DeliverySlotFullException;
use App\Models\DeliverySlot;
use Illuminate\Support\Facades\DB;

class DeliverySlotBookingService
{
    public function book(DeliverySlot $slot): void
    {
        DB::transaction(function () use ($slot) {
            $locked = DeliverySlot::query()->lockForUpdate()->find($slot->id);

            if ($locked->booked_count >= $locked->capacity) {
                throw DeliverySlotFullException::forSlot($locked);
            }

            $locked->increment('booked_count');
        });
    }

    public function release(DeliverySlot $slot): void
    {
        DB::transaction(function () use ($slot) {
            DeliverySlot::query()->lockForUpdate()->find($slot->id)?->decrement('booked_count');
        });
    }
}
