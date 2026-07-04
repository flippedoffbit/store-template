<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentGateway;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'payment_gateway_id' => PaymentGateway::factory(),
            'gateway_code' => 'fake',
            'state' => 'created',
            'amount_paise' => fake()->numberBetween(29900, 499900),
            'currency' => 'INR',
            'idempotency_key' => (string) Str::ulid(),
            'attempt_number' => 1,
        ];
    }
}
