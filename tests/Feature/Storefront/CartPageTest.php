<?php

use App\Livewire\Storefront\CartPage;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function cartPageFixture(): array
{
    $user = User::factory()->create();
    $product = Product::factory()->create(['name' => 'Nimbus Backpack']);
    $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'price_paise' => 200000]);
    $cart = Cart::factory()->create(['user_id' => $user->id]);
    $item = CartItem::factory()->create([
        'cart_id' => $cart->id,
        'product_variant_id' => $variant->id,
        'quantity' => 1,
        'unit_price_paise' => 200000,
    ]);

    return compact('user', 'product', 'variant', 'cart', 'item');
}

test('the empty cart shows an empty state instead of totals', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    Cart::factory()->create(['user_id' => $user->id]);

    Livewire::test(CartPage::class)
        ->assertSee('Your cart is empty')
        ->assertDontSee('Proceed to checkout');
});

test('the cart page lists items and totals', function () {
    ['user' => $user, 'product' => $product] = cartPageFixture();
    $this->actingAs($user);

    Livewire::test(CartPage::class)
        ->assertSee('Nimbus Backpack')
        ->assertSee('Proceed to checkout');
});

test('updating quantity persists the new value', function () {
    ['user' => $user, 'item' => $item] = cartPageFixture();
    $this->actingAs($user);

    Livewire::test(CartPage::class)
        ->call('updateQuantity', $item->id, 3);

    expect($item->fresh()->quantity)->toBe(3);
});

test('setting quantity to zero deletes the line', function () {
    ['user' => $user, 'item' => $item] = cartPageFixture();
    $this->actingAs($user);

    Livewire::test(CartPage::class)
        ->call('updateQuantity', $item->id, 0);

    expect(CartItem::find($item->id))->toBeNull();
});

test('removing a line deletes the cart item', function () {
    ['user' => $user, 'item' => $item] = cartPageFixture();
    $this->actingAs($user);

    Livewire::test(CartPage::class)
        ->call('removeItem', $item->id)
        ->assertSee('Your cart is empty');

    expect(CartItem::find($item->id))->toBeNull();
});

test('applying a valid coupon attaches it to the cart', function () {
    ['user' => $user, 'cart' => $cart] = cartPageFixture();
    $this->actingAs($user);
    $coupon = Coupon::factory()->create(['code' => 'SAVE10']);

    Livewire::test(CartPage::class)
        ->set('couponCode', 'SAVE10')
        ->call('applyCoupon')
        ->assertSee('Coupon applied.');

    expect($cart->fresh()->coupon_id)->toBe($coupon->id);
});

test('applying an unknown coupon shows an error and does not attach anything', function () {
    ['user' => $user, 'cart' => $cart] = cartPageFixture();
    $this->actingAs($user);

    Livewire::test(CartPage::class)
        ->set('couponCode', 'DOES-NOT-EXIST')
        ->call('applyCoupon')
        ->assertSee('could not be found');

    expect($cart->fresh()->coupon_id)->toBeNull();
});
