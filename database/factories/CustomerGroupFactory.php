<?php

namespace Database\Factories;

use App\Models\CustomerGroup;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CustomerGroup>
 */
class CustomerGroupFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->randomElement(['Retail', 'Wholesale', 'VIP']);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'discount_bps' => 0,
            'tax_exempt' => false,
            'is_default' => $name === 'Retail',
        ];
    }
}
