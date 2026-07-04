<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('a user with no role cannot access the admin panel', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/admin')->assertForbidden();
});

test('a user with the support role can access the admin panel', function () {
    $user = User::factory()->create();
    Role::findOrCreate('support', 'web');
    $user->assignRole('support');

    $this->actingAs($user)->get('/admin')->assertOk();
});
