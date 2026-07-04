<?php

namespace Database\Factories;

use App\Models\ShippingClass;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ShippingClass>
 */
class ShippingClassFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->randomElement(['Standard', 'Fragile', 'Oversized', 'Frozen']);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->sentence(),
        ];
    }
}
