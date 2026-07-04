<?php

namespace Database\Factories;

use App\Models\PaymentGateway;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentGateway>
 */
class PaymentGatewayFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'fake-'.fake()->unique()->numberBetween(1000, 999999),
            'driver' => 'fake',
            'display_name' => 'Fake Gateway',
            'is_enabled' => true,
            'mode' => 'sandbox',
            'supports_webhooks' => false,
            'supports_polling' => true,
        ];
    }
}
