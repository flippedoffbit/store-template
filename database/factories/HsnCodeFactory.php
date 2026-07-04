<?php

namespace Database\Factories;

use App\Models\HsnCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HsnCode>
 */
class HsnCodeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => (string) fake()->unique()->numberBetween(1000, 9999),
            'description' => fake()->words(3, true),
            'gst_rate_bps' => fake()->randomElement([0, 500, 1200, 1800, 2800]),
        ];
    }
}
