<?php

use App\Livewire\Storefront\Account\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('a user can update their profile details', function () {
    $user = User::factory()->create(['name' => 'Old Name', 'email' => 'old@example.com']);

    Livewire::actingAs($user)
        ->test(Profile::class)
        ->set('name', 'New Name')
        ->set('email', 'new@example.com')
        ->set('phone', '9876543210')
        ->call('updateProfile')
        ->assertHasNoErrors();

    expect($user->fresh())
        ->name->toBe('New Name')
        ->email->toBe('new@example.com')
        ->phone->toBe('9876543210');
});

test('profile update enforces email uniqueness against other users', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create(['email' => 'taken@example.com']);

    Livewire::actingAs($user)
        ->test(Profile::class)
        ->set('email', 'taken@example.com')
        ->call('updateProfile')
        ->assertHasErrors(['email']);

    expect($user->fresh()->email)->not->toBe('taken@example.com');
});

test('a user keeping their own email does not trigger a uniqueness error', function () {
    $user = User::factory()->create(['email' => 'me@example.com']);

    Livewire::actingAs($user)
        ->test(Profile::class)
        ->set('email', 'me@example.com')
        ->set('name', 'Still Me')
        ->call('updateProfile')
        ->assertHasNoErrors();
});

test('a user can change their password after verifying the current one', function () {
    $user = User::factory()->create(['password' => 'old-password']);

    Livewire::actingAs($user)
        ->test(Profile::class)
        ->set('current_password', 'old-password')
        ->set('new_password', 'brand-new-password')
        ->set('new_password_confirmation', 'brand-new-password')
        ->call('updatePassword')
        ->assertHasNoErrors();

    expect(Hash::check('brand-new-password', $user->fresh()->password))->toBeTrue();
});

test('changing password fails when the current password is wrong', function () {
    $user = User::factory()->create(['password' => 'old-password']);

    Livewire::actingAs($user)
        ->test(Profile::class)
        ->set('current_password', 'wrong-password')
        ->set('new_password', 'brand-new-password')
        ->set('new_password_confirmation', 'brand-new-password')
        ->call('updatePassword')
        ->assertHasErrors(['current_password']);

    expect(Hash::check('old-password', $user->fresh()->password))->toBeTrue();
});
