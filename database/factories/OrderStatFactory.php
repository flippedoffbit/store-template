<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderStat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderStat>
 */
class OrderStatFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'date' => today(),
            'status' => 'paid',
            'net_total_paise' => 100000,
            'tax_paise' => 18000,
            'shipping_paise' => 5000,
            'discount_paise' => 0,
            'refund_paise' => 0,
            'num_items' => 1,
        ];
    }
}
