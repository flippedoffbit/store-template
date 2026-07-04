<?php

use App\Livewire\Storefront\CartDrawer;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function drawerTestFixture(): array
{
    $user = User::factory()->create();
    $product = Product::factory()->create(['name' => 'Aurora Desk Lamp']);
    $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'price_paise' => 150000]);
    $cart = Cart::factory()->create(['user_id' => $user->id]);
    $item = CartItem::factory()->create([
        'cart_id' => $cart->id,
        'product_variant_id' => $variant->id,
        'quantity' => 2,
        'unit_price_paise' => 150000,
    ]);

    return compact('user', 'product', 'variant', 'cart', 'item');
}

test('cart drawer shows the items currently in the cart', function () {
    ['user' => $user, 'product' => $product] = drawerTestFixture();
    $this->actingAs($user);

    Livewire::test(CartDrawer::class)
        ->assertSee('Aurora Desk Lamp')
        ->assertSee('2');
});

test('incrementing a line in the drawer persists the new quantity', function () {
    ['user' => $user, 'item' => $item] = drawerTestFixture();
    $this->actingAs($user);

    Livewire::test(CartDrawer::class)
        ->call('incrementItem', $item->id);

    expect($item->fresh()->quantity)->toBe(3);
});

test('decrementing to zero removes the line entirely', function () {
    ['user' => $user, 'item' => $item] = drawerTestFixture();
    $this->actingAs($user);
    $item->update(['quantity' => 1]);

    Livewire::test(CartDrawer::class)
        ->call('decrementItem', $item->id);

    expect(CartItem::find($item->id))->toBeNull();
});

test('removing a line deletes the cart item', function () {
    ['user' => $user, 'item' => $item] = drawerTestFixture();
    $this->actingAs($user);

    Livewire::test(CartDrawer::class)
        ->call('removeItem', $item->id)
        ->assertSee('Your cart is empty');

    expect(CartItem::find($item->id))->toBeNull();
});

test('the drawer refreshes when another component dispatches cart-updated', function () {
    ['user' => $user, 'cart' => $cart, 'variant' => $variant] = drawerTestFixture();
    $this->actingAs($user);

    $component = Livewire::test(CartDrawer::class);

    // Simulate another component (e.g. ProductVariantPicker) adding a second
    // line directly, then notifying listeners.
    CartItem::factory()->create([
        'cart_id' => $cart->id,
        'product_variant_id' => ProductVariant::factory()->create(['product_id' => $variant->product_id])->id,
        'quantity' => 1,
        'unit_price_paise' => 5000,
    ]);

    $component->dispatch('cart-updated')->assertSee('3');
});
