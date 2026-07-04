<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['owner', 'manager', 'support'] as $role) {
            Role::findOrCreate($role, 'web');
        }

        User::where('email', 'admin@example.com')->first()?->assignRole('owner');
    }
}
