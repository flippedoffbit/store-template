<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionPlan>
 */
class SubscriptionPlanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'name' => fake()->words(2, true).' plan',
            'billing_interval' => 'month',
            'interval_count' => 1,
            'price_paise' => fake()->numberBetween(29900, 199900),
            'signup_fee_paise' => 0,
            'trial_days' => 0,
            'is_active' => true,
        ];
    }
}
