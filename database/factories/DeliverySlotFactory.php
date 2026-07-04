<?php

namespace Database\Factories;

use App\Models\DeliverySlot;
use App\Models\ShippingZone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeliverySlot>
 */
class DeliverySlotFactory extends Factory
{
    public function definition(): array
    {
        return [
            'shipping_zone_id' => ShippingZone::factory(),
            'date' => now()->addDay()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '13:00',
            'capacity' => 10,
            'booked_count' => 0,
            'surcharge_paise' => 0,
        ];
    }
}
