<?php

use App\Livewire\Storefront\Account\WishlistPage;
use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('a user with no wishlist sees an empty state instead of an error', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(WishlistPage::class)
        ->assertOk()
        ->assertSee('wishlist is empty');
});

test('a user can see and remove their wishlist items', function () {
    $user = User::factory()->create();
    $wishlist = Wishlist::create(['user_id' => $user->id, 'name' => 'My Wishlist']);
    $product = Product::factory()->create(['name' => 'Wishlisted Widget']);
    $item = WishlistItem::create([
        'wishlist_id' => $wishlist->id,
        'product_id' => $product->id,
        'added_at' => now(),
    ]);

    Livewire::actingAs($user)
        ->test(WishlistPage::class)
        ->assertOk()
        ->assertSee('Wishlisted Widget')
        ->call('removeItem', $item->id);

    expect(WishlistItem::find($item->id))->toBeNull();
});
