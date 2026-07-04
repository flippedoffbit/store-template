<?php

use App\Domain\Storefront\Services\CartResolver;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

uses(RefreshDatabase::class);

test('a guest without a cookie gets a new cart and a cookie is queued', function () {
    $request = Request::create('/');

    $cart = app(CartResolver::class)->resolve($request);

    expect($cart->status->value)->toBe('active')
        ->and($cart->session_token)->not->toBeNull()
        ->and(Cookie::hasQueued(CartResolver::COOKIE_NAME))->toBeTrue();
});

test('a guest with an existing cookie reuses the same cart', function () {
    $existing = Cart::factory()->create(['user_id' => null, 'session_token' => 'abc-123', 'status' => 'active']);
    $request = Request::create('/');
    $request->cookies->set(CartResolver::COOKIE_NAME, 'abc-123');

    $cart = app(CartResolver::class)->resolve($request);

    expect($cart->id)->toBe($existing->id);
});

test('an authenticated user gets their own active cart, created once', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $first = app(CartResolver::class)->resolve();
    $second = app(CartResolver::class)->resolve();

    expect($first->id)->toBe($second->id)
        ->and($first->user_id)->toBe($user->id);
});

test('merging a guest cart into a user cart sums quantities for duplicate variants and marks the guest cart merged', function () {
    $user = User::factory()->create();
    $variant = ProductVariant::factory()->create();
    $otherVariant = ProductVariant::factory()->create();

    $guestCart = Cart::factory()->create(['user_id' => null, 'session_token' => 'guest-token', 'status' => 'active']);
    CartItem::factory()->create(['cart_id' => $guestCart->id, 'product_variant_id' => $variant->id, 'quantity' => 2]);
    CartItem::factory()->create(['cart_id' => $guestCart->id, 'product_variant_id' => $otherVariant->id, 'quantity' => 1]);

    $userCart = Cart::factory()->create(['user_id' => $user->id, 'status' => 'active']);
    CartItem::factory()->create(['cart_id' => $userCart->id, 'product_variant_id' => $variant->id, 'quantity' => 3]);

    app(CartResolver::class)->mergeGuestCartIntoUser('guest-token', $user);

    expect($userCart->items()->where('product_variant_id', $variant->id)->first()->quantity)->toBe(5)
        ->and($userCart->items()->where('product_variant_id', $otherVariant->id)->first()->quantity)->toBe(1)
        ->and($guestCart->fresh()->status->value)->toBe('merged');
});
