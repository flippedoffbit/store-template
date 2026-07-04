<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SettingsSeeder::class,
            UserSeeder::class,
            RoleSeeder::class,
            CatalogSeeder::class,
            ContentSeeder::class,
        ]);
    }
}
