<?php

use App\Domain\Storefront\Services\CartResolver;
use App\Livewire\Storefront\Auth\Login;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('correct credentials log the user in and redirect home', function () {
    $user = User::factory()->create(['password' => 'correct-password']);

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'correct-password')
        ->call('submit')
        ->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($user);
});

test('wrong password fails validation and does not log the user in', function () {
    $user = User::factory()->create(['password' => 'correct-password']);

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'wrong-password')
        ->call('submit')
        ->assertHasErrors(['email']);

    $this->assertGuest();
});

test('logging in merges the guest cart into the user cart', function () {
    $user = User::factory()->create(['password' => 'correct-password']);
    $variant = ProductVariant::factory()->create();

    $guestCart = Cart::factory()->create([
        'user_id' => null,
        'session_token' => 'guest-token-123',
        'status' => 'active',
    ]);
    CartItem::factory()->create([
        'cart_id' => $guestCart->id,
        'product_variant_id' => $variant->id,
        'quantity' => 2,
    ]);

    Livewire::withCookie(CartResolver::COOKIE_NAME, 'guest-token-123')
        ->test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'correct-password')
        ->call('submit');

    $this->assertAuthenticatedAs($user);

    $userCart = Cart::query()->where('user_id', $user->id)->where('status', 'active')->first();

    expect($userCart)->not->toBeNull();
    expect($userCart->items()->where('product_variant_id', $variant->id)->first()?->quantity)->toBe(2);
    expect($guestCart->fresh()->status->value)->toBe('merged');
});
