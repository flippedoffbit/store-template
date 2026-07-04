<?php

namespace Database\Factories;

use App\Models\ProductVariant;
use App\Models\Subscription;
use App\Models\SubscriptionItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionItem>
 */
class SubscriptionItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'subscription_id' => Subscription::factory(),
            'product_variant_id' => ProductVariant::factory(),
            'quantity' => 1,
            'unit_price_paise' => fake()->numberBetween(29900, 199900),
        ];
    }
}
