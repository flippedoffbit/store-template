<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\LoyaltyAccount;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Store Admin',
            'email' => 'admin@example.com',
            'is_admin' => true,
        ]);

        User::factory(5)
            ->has(Address::factory(), 'addresses')
            ->create()
            ->each(function (User $user) {
                Wallet::factory()->create(['user_id' => $user->id]);
                LoyaltyAccount::factory()->create(['user_id' => $user->id]);
            });
    }
}
