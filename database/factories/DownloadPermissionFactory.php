<?php

namespace Database\Factories;

use App\Models\DownloadableFile;
use App\Models\DownloadPermission;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DownloadPermission>
 */
class DownloadPermissionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'order_item_id' => OrderItem::factory(),
            'downloadable_file_id' => DownloadableFile::factory(),
            'access_token' => Str::random(48),
            'downloads_remaining' => 5,
            'download_count' => 0,
            'expires_at' => now()->addDays(30),
            'granted_at' => now(),
        ];
    }
}
