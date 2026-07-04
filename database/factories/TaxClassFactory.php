<?php

namespace Database\Factories;

use App\Models\TaxClass;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TaxClass>
 */
class TaxClassFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->randomElement(['Standard', 'Reduced', 'Zero', 'Exempt']);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'is_default' => $name === 'Standard',
        ];
    }
}
