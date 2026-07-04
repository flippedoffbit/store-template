<?php

namespace Database\Factories;

use App\Models\Currency;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Currency>
 */
class CurrencyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'INR',
            'symbol' => "\u{20b9}",
            'rate_to_base_bps' => 10000,
            'is_active' => true,
            'is_base' => true,
            'sort_order' => 0,
        ];
    }

    public function usd(): static
    {
        return $this->state(fn () => [
            'code' => 'USD',
            'symbol' => '$',
            'rate_to_base_bps' => 120,
            'is_base' => false,
        ]);
    }
}
