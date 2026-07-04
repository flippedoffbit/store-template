<?php

namespace Database\Factories;

use App\Enums\ImportStagingStatus;
use App\Models\ImportBatch;
use App\Models\ImportSource;
use App\Models\ImportStaging;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImportStaging>
 */
class ImportStagingFactory extends Factory
{
    public function definition(): array
    {
        $sku = 'SKU-'.fake()->unique()->numberBetween(10000, 99999);
        $name = fake()->words(3, true);

        return [
            'import_batch_id' => ImportBatch::factory(),
            'import_source_id' => ImportSource::factory(),
            'source_url' => fake()->url(),
            'source_sku' => $sku,
            'raw_payload' => ['title' => $name, 'item_id' => $sku, 'cost' => '19.99'],
            'normalized' => [
                'name' => $name,
                'description' => fake()->sentence(),
                'sku' => $sku,
                'source_price' => '19.99',
                'source_currency' => 'USD',
                'image_urls' => [],
                'attributes' => [],
                'source_url' => fake()->url(),
            ],
            'status' => ImportStagingStatus::Pending,
            'dedupe_key' => fake()->unique()->sha256(),
        ];
    }
}
