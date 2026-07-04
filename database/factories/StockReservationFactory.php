<?php

namespace Database\Factories;

use App\Models\InventoryItem;
use App\Models\StockReservation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockReservation>
 */
class StockReservationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'inventory_item_id' => InventoryItem::factory(),
            'quantity' => fake()->numberBetween(1, 3),
            'status' => 'active',
            'expires_at' => now()->addMinutes(30),
        ];
    }
}
