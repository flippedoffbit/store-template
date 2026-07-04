<?php

namespace Database\Factories;

use App\Models\ShippingZone;
use App\Models\ShippingZonePincode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShippingZonePincode>
 */
class ShippingZonePincodeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'shipping_zone_id' => ShippingZone::factory(),
            'pincode_start' => '400000',
            'pincode_end' => '400999',
            'priority' => 0,
        ];
    }
}
