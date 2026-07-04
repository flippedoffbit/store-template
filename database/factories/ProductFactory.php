<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'brand_id' => Brand::factory(),
            'product_type' => 'variable',
            'name' => Str::title($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1000, 9999),
            'short_description' => fake()->sentence(),
            'description' => fake()->paragraphs(3, true),
            'is_active' => true,
            'status' => 'published',
            'catalog_visibility' => 'visible',
            'published_at' => now(),
        ];
    }

    public function simple(): static
    {
        return $this->state(fn () => ['product_type' => 'simple']);
    }
}
