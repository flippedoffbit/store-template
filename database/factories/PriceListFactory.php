<?php

namespace Database\Factories;

use App\Models\CustomerGroup;
use App\Models\PriceList;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PriceList>
 */
class PriceListFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true).' price list',
            'customer_group_id' => CustomerGroup::factory(),
            'currency' => 'INR',
            'priority' => 0,
            'is_active' => true,
        ];
    }
}
