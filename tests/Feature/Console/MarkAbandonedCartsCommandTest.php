<?php

use App\Enums\CartStatus;
use App\Models\AbandonedCart;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a stale non-empty cart is marked abandoned and recorded for recovery', function () {
    $variant = ProductVariant::factory()->create();
    $user = User::factory()->create();
    $cart = Cart::factory()->create(['user_id' => $user->id, 'status' => CartStatus::Active]);
    CartItem::factory()->create(['cart_id' => $cart->id, 'product_variant_id' => $variant->id, 'added_at' => now()->subHours(6)]);

    $this->artisan('carts:mark-abandoned')->assertSuccessful();

    expect($cart->fresh()->status)->toBe(CartStatus::Abandoned)
        ->and(AbandonedCart::where('cart_id', $cart->id)->where('email', $user->email)->exists())->toBeTrue();
});

test('a recently-active cart is left alone', function () {
    $variant = ProductVariant::factory()->create();
    $cart = Cart::factory()->create(['status' => CartStatus::Active]);
    CartItem::factory()->create(['cart_id' => $cart->id, 'product_variant_id' => $variant->id, 'added_at' => now()->subMinutes(30)]);

    $this->artisan('carts:mark-abandoned')->assertSuccessful();

    expect($cart->fresh()->status)->toBe(CartStatus::Active);
});

test('an empty cart is never marked abandoned', function () {
    $cart = Cart::factory()->create(['status' => CartStatus::Active, 'updated_at' => now()->subDays(1)]);

    $this->artisan('carts:mark-abandoned')->assertSuccessful();

    expect($cart->fresh()->status)->toBe(CartStatus::Active);
});

test('a stale guest cart uses its own captured email', function () {
    $variant = ProductVariant::factory()->create();
    $cart = Cart::factory()->create(['user_id' => null, 'email' => 'guest@example.com', 'status' => CartStatus::Active]);
    CartItem::factory()->create(['cart_id' => $cart->id, 'product_variant_id' => $variant->id, 'added_at' => now()->subHours(6)]);

    $this->artisan('carts:mark-abandoned')->assertSuccessful();

    expect(AbandonedCart::where('cart_id', $cart->id)->where('email', 'guest@example.com')->exists())->toBeTrue();
});
