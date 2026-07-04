<?php

namespace Database\Factories;

use App\Models\PaymentGateway;
use App\Models\PaymentToken;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentToken>
 */
class PaymentTokenFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'payment_gateway_id' => PaymentGateway::factory(),
            'gateway_token' => 'tok_'.fake()->uuid(),
            'type' => 'card',
            'brand' => 'visa',
            'last_four' => (string) fake()->numberBetween(1000, 9999),
            'expiry_month' => fake()->numberBetween(1, 12),
            'expiry_year' => (int) now()->addYears(2)->format('Y'),
            'is_default' => false,
        ];
    }
}
