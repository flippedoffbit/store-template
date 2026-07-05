<?php

use App\Domain\Orders\Services\CheckoutService;
use App\Enums\CartStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\PaymentGateway;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/*
| Cross-channel parity: one account + one dataset serves web and mobile.
| mobilePurchasableVariant() / mobileAddressPayload() are defined in
| MobileCartCheckoutTest.php and shared across the suite.
*/

test('an account created via the API authenticates on the web (shared credentials)', function () {
    $this->postJson('/api/mobile/v1/auth/register', [
        'name' => 'Cross Channel',
        'email' => 'cross@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertCreated();

    // The web guard (Auth::attempt, used by the Livewire Login component) accepts
    // the exact same credentials — the API and web share the users table + hashing.
    expect(Auth::attempt(['email' => 'cross@example.com', 'password' => 'Password123!']))->toBeTrue();
});

test('an order placed through the web checkout service is visible via the mobile account API', function () {
    $variant = mobilePurchasableVariant();
    $user = User::factory()->create();

    // Simulate a purchase made on the WEB (drive CheckoutService directly, exactly
    // as the Livewire Checkout::placeOrder does).
    $cart = Cart::factory()->create(['user_id' => $user->id]);
    CartItem::factory()->create(['cart_id' => $cart->id, 'product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price_paise' => 1]);
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake', 'is_enabled' => true]);

    $order = app(CheckoutService::class)->checkout(
        cart: $cart->fresh(),
        email: $user->email,
        billingAddress: mobileAddressPayload(),
        shippingAddress: mobileAddressPayload(),
        gateway: $gateway,
    );

    // The mobile app sees that web order under the same account.
    Sanctum::actingAs($user);
    $this->getJson('/api/mobile/v1/account/orders')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.number', $order->number);

    $this->getJson('/api/mobile/v1/account/orders/'.$order->ulid)->assertOk();
});

test('an address created via the API is the same record the web account reads', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/mobile/v1/account/addresses', [
        'name' => 'Home', 'line1' => '1 MG Road', 'city' => 'Mumbai',
        'state' => 'Maharashtra', 'pincode' => '400001', 'country' => 'IN',
    ])->assertCreated();

    // What the web Livewire Addresses component reads ($user->addresses()) now
    // contains the API-created row — same relation, same table.
    expect($user->fresh()->addresses()->where('line1', '1 MG Road')->exists())->toBeTrue();
});

test('a logged-in user sees the same account cart on web and mobile', function () {
    $variant = mobilePurchasableVariant();
    $user = User::factory()->create();

    // A web session would resolve/create this same Active user cart.
    $cart = Cart::factory()->create(['user_id' => $user->id, 'status' => CartStatus::Active]);
    CartItem::factory()->create(['cart_id' => $cart->id, 'product_variant_id' => $variant->id, 'quantity' => 3, 'unit_price_paise' => $variant->price_paise->paise()]);

    // The mobile API resolves the cart by identity — no X-Cart-Token needed — and
    // returns the identical cart the web built.
    Sanctum::actingAs($user);
    $this->getJson('/api/mobile/v1/cart')
        ->assertOk()
        ->assertJsonPath('data.item_count', 3);
});

test('a guest cart built on mobile merges into the account on login (same as the web login flow)', function () {
    $variant = mobilePurchasableVariant();
    $user = User::factory()->create(['email' => 'merger@example.com', 'password' => 'Password123!']);

    // Guest adds an item on mobile → receives a cart token.
    $add = $this->postJson('/api/mobile/v1/cart/items', ['product_variant_id' => $variant->id, 'quantity' => 2])->assertSuccessful();
    $token = $add->json('data.cart_token');

    // Logging in with that token folds the guest cart into the account cart.
    $this->withHeaders(['X-Cart-Token' => $token])->postJson('/api/mobile/v1/auth/login', [
        'email' => 'merger@example.com',
        'password' => 'Password123!',
    ])->assertOk();

    Sanctum::actingAs($user->fresh());
    $this->getJson('/api/mobile/v1/cart')->assertOk()->assertJsonPath('data.item_count', 2);
});
