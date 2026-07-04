<?php

namespace Database\Factories;

use App\Models\InventoryItem;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryItem>
 */
class InventoryItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_variant_id' => ProductVariant::factory(),
            'on_hand' => fake()->numberBetween(10, 200),
            'reserved' => 0,
            'safety_stock' => 5,
            'backorderable' => false,
            'low_stock_threshold' => 10,
        ];
    }
}
