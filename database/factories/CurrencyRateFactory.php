<?php

namespace Database\Factories;

use App\Models\CurrencyRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CurrencyRate>
 */
class CurrencyRateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'from_currency' => 'USD',
            'to_currency' => 'INR',
            'rate_bps' => 830000,
            'effective_from' => today(),
        ];
    }
}
