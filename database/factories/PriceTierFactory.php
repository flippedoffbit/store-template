<?php

namespace Database\Factories;

use App\Models\CustomerGroup;
use App\Models\PriceTier;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PriceTier>
 */
class PriceTierFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_variant_id' => ProductVariant::factory(),
            'customer_group_id' => CustomerGroup::factory(),
            'min_quantity' => fake()->numberBetween(2, 10),
            'price_paise' => fake()->numberBetween(19900, 399900),
        ];
    }
}
