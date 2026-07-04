<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderFee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderFee>
 */
class OrderFeeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'name' => 'Cash on delivery fee',
            'amount_paise' => fake()->numberBetween(1000, 5000),
            'tax_paise' => 0,
            'taxable' => false,
        ];
    }
}
