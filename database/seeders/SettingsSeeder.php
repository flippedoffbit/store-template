<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['group' => 'tax', 'key' => 'home_state_code', 'value' => '27'],
            ['group' => 'tax', 'key' => 'prices_include_tax', 'value' => false],
            ['group' => 'tax', 'key' => 'display_shop', 'value' => 'excl'],
            ['group' => 'tax', 'key' => 'display_cart', 'value' => 'excl'],
            ['group' => 'tax', 'key' => 'round_at', 'value' => 'line'],
            ['group' => 'store', 'key' => 'checkout_reservation_minutes', 'value' => 30],
            ['group' => 'payment', 'key' => 'ttl_minutes', 'value' => 20],
        ] as $setting) {
            Setting::create($setting);
        }
    }
}
