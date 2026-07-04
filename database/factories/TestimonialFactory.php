<?php

namespace Database\Factories;

use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Testimonial>
 */
class TestimonialFactory extends Factory
{
    public function definition(): array
    {
        return [
            'author' => fake()->name(),
            'role' => fake()->jobTitle(),
            'body' => fake()->paragraph(),
            'rating' => fake()->numberBetween(4, 5),
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
