<?php

namespace Database\Factories;

use App\Enums\StockNotificationStatus;
use App\Models\ProductVariant;
use App\Models\StockNotification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockNotification>
 */
class StockNotificationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_variant_id' => ProductVariant::factory(),
            'email' => fake()->safeEmail(),
            'status' => StockNotificationStatus::Pending,
        ];
    }
}
