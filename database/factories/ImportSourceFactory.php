<?php

namespace Database\Factories;

use App\Enums\ImportDriver;
use App\Models\ImportSource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImportSource>
 */
class ImportSourceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company().' import',
            'driver' => ImportDriver::Csv,
            'config' => [
                'path' => '',
                'field_mapping' => [
                    'name' => 'title',
                    'sku' => 'item_id',
                    'price' => 'cost',
                ],
            ],
            'price_rule' => ['markup_pct' => 20],
            'source_currency' => 'USD',
            'rewrite_descriptions' => false,
            'is_active' => true,
        ];
    }
}
