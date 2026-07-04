<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->name(),
            'line1' => fake()->streetAddress(),
            'city' => fake()->city(),
            'state' => fake()->state(),
            'state_code' => (string) fake()->numberBetween(10, 99),
            'pincode' => fake()->numerify('######'),
            'country' => 'IN',
            'phone' => fake()->numerify('##########'),
            'is_default_billing' => true,
            'is_default_shipping' => true,
        ];
    }
}
