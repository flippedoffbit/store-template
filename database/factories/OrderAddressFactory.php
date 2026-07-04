<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderAddress;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderAddress>
 */
class OrderAddressFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'type' => 'billing',
            'name' => fake()->name(),
            'line1' => fake()->streetAddress(),
            'city' => fake()->city(),
            'state' => fake()->state(),
            'state_code' => (string) fake()->numberBetween(10, 99),
            'pincode' => fake()->numerify('######'),
            'country' => 'IN',
            'phone' => fake()->numerify('##########'),
        ];
    }
}
