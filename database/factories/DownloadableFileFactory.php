<?php

namespace Database\Factories;

use App\Models\DownloadableFile;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DownloadableFile>
 */
class DownloadableFileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'name' => fake()->words(2, true).'.pdf',
            'disk' => 'local',
            'path' => 'downloads/'.fake()->uuid().'.pdf',
            'download_limit' => 5,
            'expiry_days' => 30,
        ];
    }
}
