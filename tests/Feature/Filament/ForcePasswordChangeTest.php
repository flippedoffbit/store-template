<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function adminUser(bool $mustChange): User
{
    Role::findOrCreate('owner', 'web');
    $user = User::factory()->create([
        'is_admin' => true,
        'must_change_password' => $mustChange,
    ]);
    $user->assignRole('owner');

    return $user;
}

it('keeps an admin with the shared password on the profile page', function () {
    $this->actingAs(adminUser(mustChange: true));

    $this->get('/admin')->assertRedirectContains('/admin/profile');
    $this->get('/admin/profile')->assertOk();          // the profile page itself is allowed
});

it('lets an admin who has changed their password through', function () {
    $this->actingAs(adminUser(mustChange: false));

    $this->get('/admin')->assertOk();
});
