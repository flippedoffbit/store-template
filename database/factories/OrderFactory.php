<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'number' => 'ORD-'.strtoupper(Str::random(8)),
            'user_id' => User::factory(),
            'email' => fake()->safeEmail(),
            'status' => 'pending',
            'currency' => 'INR',
            'created_via' => 'storefront',
            'is_editable' => true,
        ];
    }
}
