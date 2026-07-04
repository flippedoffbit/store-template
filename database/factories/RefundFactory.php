<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Refund>
 */
class RefundFactory extends Factory
{
    public function definition(): array
    {
        return [
            'payment_id' => Payment::factory(),
            'order_id' => Order::factory(),
            'amount_paise' => fake()->numberBetween(1000, 50000),
            'state' => 'requested',
            'reason' => fake()->sentence(),
            'idempotency_key' => (string) Str::ulid(),
        ];
    }
}
