<?php

namespace Database\Factories;

use App\Models\AbandonedCart;
use App\Models\Cart;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AbandonedCart>
 */
class AbandonedCartFactory extends Factory
{
    public function definition(): array
    {
        return [
            'cart_id' => Cart::factory(),
            'email' => fake()->safeEmail(),
            'reminders_sent' => 0,
        ];
    }
}
