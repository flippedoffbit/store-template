<?php

namespace Database\Factories;

use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('SAVE##??')),
            'name' => fake()->words(2, true),
            'type' => 'percentage',
            'value' => 1000,
            'applies_to' => 'cart',
            'usage_limit_per_user' => 1,
            'used_count' => 0,
            'is_active' => true,
        ];
    }
}
