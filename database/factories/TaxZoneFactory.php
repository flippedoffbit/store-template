<?php

namespace Database\Factories;

use App\Models\TaxZone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaxZone>
 */
class TaxZoneFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->state(),
            'state_code' => (string) fake()->unique()->numberBetween(10, 99),
            'state_name' => fake()->state(),
            'is_union_territory' => false,
        ];
    }
}
