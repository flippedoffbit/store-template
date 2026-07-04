<?php

namespace Database\Factories;

use App\Models\Media;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'imageable_type' => Product::class,
            'imageable_id' => Product::factory(),
            'disk' => 'public',
            'path' => 'products/'.fake()->uuid().'.jpg',
            'alt' => fake()->words(3, true),
            'is_primary' => false,
            'sort_order' => 0,
        ];
    }
}
