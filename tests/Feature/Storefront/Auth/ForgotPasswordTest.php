<?php

use App\Livewire\Storefront\Auth\ForgotPassword;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('submitting a valid email queues a password reset notification', function () {
    Notification::fake();

    $user = User::factory()->create();

    Livewire::test(ForgotPassword::class)
        ->set('email', $user->email)
        ->call('submit')
        ->assertSet('status', fn ($status) => filled($status));

    Notification::assertSentTo($user, ResetPassword::class);
});

test('submitting an unknown email still shows a generic success status without leaking account existence', function () {
    Notification::fake();

    Livewire::test(ForgotPassword::class)
        ->set('email', 'nobody@example.com')
        ->call('submit')
        ->assertSet('status', fn ($status) => filled($status));

    Notification::assertNothingSent();
});
