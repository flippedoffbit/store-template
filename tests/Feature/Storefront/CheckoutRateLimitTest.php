<?php

use App\Domain\Storefront\Services\CartResolver;
use App\Livewire\Storefront\Checkout;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('placeOrder is throttled after too many attempts from the same guest', function () {
    $variant = ProductVariant::factory()->create();
    $guestToken = 'rate-limit-guest-token';
    $cart = Cart::factory()->create(['user_id' => null, 'session_token' => $guestToken, 'status' => 'active']);
    CartItem::factory()->create(['cart_id' => $cart->id, 'product_variant_id' => $variant->id, 'quantity' => 1]);

    $test = Livewire::withCookie(CartResolver::COOKIE_NAME, $guestToken)->test(Checkout::class);

    // Deliberately no payment gateway/address filled in, so placeOrder fails
    // validation each time without actually creating an order — isolates
    // the rate limiter itself from the rest of the checkout flow. Session
    // flash assertions aren't reliable across separate Livewire::call()
    // round-trips with the array session driver, so the throttling itself
    // is verified directly via RateLimiter's own attempt counter instead.
    $test->set('paymentGatewayId', null);

    for ($i = 0; $i < 5; $i++) {
        $test->call('placeOrder')->assertHasErrors();
    }

    $rateLimitKey = 'checkout-place-order:'.request()->ip();
    expect(RateLimiter::tooManyAttempts($rateLimitKey, 5))->toBeTrue();

    // A 6th attempt is blocked before hit() runs again — the attempt count
    // stays at 5 instead of climbing to 6.
    $test->call('placeOrder');
    expect(RateLimiter::attempts($rateLimitKey))->toBe(5);

    expect(Order::count())->toBe(0);
});
