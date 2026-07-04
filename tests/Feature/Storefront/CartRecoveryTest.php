<?php

use App\Domain\Storefront\Services\CartResolver;
use App\Enums\CartStatus;
use App\Models\AbandonedCart;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

test('a valid signed recovery link reactivates the abandoned cart', function () {
    $variant = ProductVariant::factory()->create();
    $cart = Cart::factory()->create(['status' => CartStatus::Abandoned, 'session_token' => 'old-token']);
    CartItem::factory()->create(['cart_id' => $cart->id, 'product_variant_id' => $variant->id]);
    $abandonedCart = AbandonedCart::factory()->create(['cart_id' => $cart->id]);

    $url = URL::signedRoute('cart.recover', ['abandonedCart' => $abandonedCart]);

    $response = $this->get($url);

    $response->assertRedirect(route('cart'));
    expect($cart->fresh()->status)->toBe(CartStatus::Active);
});

test('items in a newer cart are merged into the recovered cart', function () {
    $variantA = ProductVariant::factory()->create();
    $variantB = ProductVariant::factory()->create();

    $oldCart = Cart::factory()->create(['status' => CartStatus::Abandoned, 'session_token' => 'guest-token']);
    CartItem::factory()->create(['cart_id' => $oldCart->id, 'product_variant_id' => $variantA->id, 'quantity' => 1]);
    $abandonedCart = AbandonedCart::factory()->create(['cart_id' => $oldCart->id]);

    $url = URL::signedRoute('cart.recover', ['abandonedCart' => $abandonedCart]);

    // Simulate a new guest cart having been created under the same cookie
    // token since abandonment (CartResolver would create this automatically
    // on any storefront visit, since it only ever resolves Active carts).
    $this->withCookie(CartResolver::COOKIE_NAME, 'guest-token');
    $newCart = Cart::factory()->create(['status' => CartStatus::Active, 'session_token' => 'guest-token']);
    CartItem::factory()->create(['cart_id' => $newCart->id, 'product_variant_id' => $variantB->id, 'quantity' => 2]);

    $this->get($url)->assertRedirect(route('cart'));

    expect($oldCart->fresh()->status)->toBe(CartStatus::Active)
        ->and($newCart->fresh()->status)->toBe(CartStatus::Merged)
        ->and($oldCart->items()->where('product_variant_id', $variantB->id)->value('quantity'))->toBe(2);
});

test('an unsigned or tampered link is rejected', function () {
    $cart = Cart::factory()->create(['status' => CartStatus::Abandoned]);
    $abandonedCart = AbandonedCart::factory()->create(['cart_id' => $cart->id]);

    $this->get(route('cart.recover', ['abandonedCart' => $abandonedCart]))->assertForbidden();
});

test('an already-recovered cart just redirects without reactivating', function () {
    $cart = Cart::factory()->create(['status' => CartStatus::Merged]);
    $abandonedCart = AbandonedCart::factory()->create(['cart_id' => $cart->id, 'recovered_at' => now()]);

    $url = URL::signedRoute('cart.recover', ['abandonedCart' => $abandonedCart]);

    $this->get($url)->assertRedirect(route('cart'));

    expect($cart->fresh()->status)->toBe(CartStatus::Merged);
});
