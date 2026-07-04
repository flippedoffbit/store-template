<?php

namespace Database\Factories;

use App\Models\GiftCard;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GiftCard>
 */
class GiftCardFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('GC-????-####')),
            'initial_balance_paise' => 100000,
            'balance_paise' => 100000,
            'currency' => 'INR',
            'status' => 'active',
            'issued_by' => 'purchase',
        ];
    }
}
