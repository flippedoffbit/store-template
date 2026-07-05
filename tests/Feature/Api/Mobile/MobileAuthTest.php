<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('a visitor can register and receives a token', function () {
    $response = $this->postJson('/api/mobile/v1/auth/register', [
        'name' => 'Mobile User',
        'email' => 'mobile@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response->assertCreated()
        ->assertJsonStructure(['token', 'user' => ['id', 'email'], 'cart_token'])
        ->assertJsonPath('user.email', 'mobile@example.com');

    expect(User::where('email', 'mobile@example.com')->exists())->toBeTrue();
});

test('registration rejects a duplicate email', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->postJson('/api/mobile/v1/auth/register', [
        'name' => 'Dup',
        'email' => 'taken@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertStatus(422)->assertJsonValidationErrorFor('email');
});

test('a user can log in with valid credentials', function () {
    User::factory()->create(['email' => 'login@example.com', 'password' => 'secret-password']);

    $this->postJson('/api/mobile/v1/auth/login', [
        'email' => 'login@example.com',
        'password' => 'secret-password',
    ])->assertOk()->assertJsonStructure(['token', 'user']);
});

test('login fails with wrong password', function () {
    User::factory()->create(['email' => 'login@example.com', 'password' => 'secret-password']);

    $this->postJson('/api/mobile/v1/auth/login', [
        'email' => 'login@example.com',
        'password' => 'wrong',
    ])->assertStatus(422);
});

test('the me endpoint requires authentication', function () {
    $this->getJson('/api/mobile/v1/auth/me')->assertUnauthorized();
});

test('an authenticated user can fetch their profile and log out', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->getJson('/api/mobile/v1/auth/me')->assertOk()->assertJsonPath('data.id', $user->id);
    $this->postJson('/api/mobile/v1/auth/logout')->assertOk();
});
