<?php

use App\Livewire\Storefront\Auth\ResetPassword;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('a valid token resets the password so the user can log in with it', function () {
    $user = User::factory()->create(['password' => 'old-password']);

    $token = Password::createToken($user);

    Livewire::test(ResetPassword::class, ['token' => $token])
        ->set('email', $user->email)
        ->set('password', 'New-Password123!')
        ->set('password_confirmation', 'New-Password123!')
        ->call('submit')
        ->assertRedirect(route('login'));

    $this->assertGuest();

    expect(Auth::attempt(['email' => $user->email, 'password' => 'New-Password123!']))->toBeTrue();
});

test('an invalid token shows a generic error and does not change the password', function () {
    $user = User::factory()->create(['password' => 'old-password']);

    Livewire::test(ResetPassword::class, ['token' => 'not-a-real-token'])
        ->set('email', $user->email)
        ->set('password', 'New-Password123!')
        ->set('password_confirmation', 'New-Password123!')
        ->call('submit')
        ->assertSet('error', fn ($error) => filled($error));

    expect(Auth::attempt(['email' => $user->email, 'password' => 'old-password']))->toBeTrue();
});
