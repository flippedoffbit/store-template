<?php

namespace Database\Factories;

use App\Models\Coupon;
use App\Models\CouponTarget;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CouponTarget>
 */
class CouponTargetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'coupon_id' => Coupon::factory(),
            'target_type' => 'product',
            'target_id' => fake()->numberBetween(1, 1000),
        ];
    }
}
