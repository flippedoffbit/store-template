<?php

namespace Database\Factories;

use App\Models\ShippingZone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShippingZone>
 */
class ShippingZoneFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->city().' Zone',
            'type' => 'delivery',
            'strategy' => 'flat',
            'is_active' => true,
            'sort_order' => fake()->numberBetween(0, 100),
            'free_shipping_threshold_paise' => 500000,
        ];
    }
}
