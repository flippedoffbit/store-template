<?php

namespace Database\Factories;

use App\Models\PageSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PageSection>
 */
class PageSectionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'page' => 'home',
            'type' => 'hero',
            'title' => fake()->sentence(3),
            'is_active' => true,
            'sort_order' => 0,
            'settings' => [],
        ];
    }
}
