<?php

namespace Database\Factories;

use App\Models\DownloadLog;
use App\Models\DownloadPermission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DownloadLog>
 */
class DownloadLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'download_permission_id' => DownloadPermission::factory(),
            'ip' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'downloaded_at' => now(),
        ];
    }
}
