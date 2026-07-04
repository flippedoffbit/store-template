<?php

namespace Database\Factories;

use App\Models\Attribute;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Attribute>
 */
class AttributeFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->randomElement(['Color', 'Size', 'Material', 'Style']);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'type' => 'select',
            'is_variant_defining' => true,
            'sort_order' => 0,
        ];
    }

    public function color(): static
    {
        return $this->state(fn () => ['name' => 'Color', 'slug' => 'color', 'type' => 'color']);
    }

    public function size(): static
    {
        return $this->state(fn () => ['name' => 'Size', 'slug' => 'size', 'type' => 'select']);
    }
}
