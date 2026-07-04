<?php

namespace App\Domain\Orders\Exceptions;

use App\Models\DeliverySlot;
use RuntimeException;

class DeliverySlotFullException extends RuntimeException
{
    public static function forSlot(DeliverySlot $slot): self
    {
        return new self("Delivery slot #{$slot->id} is fully booked ({$slot->booked_count}/{$slot->capacity}).");
    }
}
