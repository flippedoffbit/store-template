<?php

namespace Database\Factories;

use App\Models\PickupLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PickupLocation>
 */
class PickupLocationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company().' Store',
            'address' => fake()->streetAddress(),
            'pincode' => fake()->numerify('######'),
            'hours' => ['mon_sat' => '10:00-20:00', 'sun' => 'closed'],
            'is_active' => true,
        ];
    }
}
