<?php

namespace App\Livewire\Storefront\Account;

use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('theme::layouts.app')]
class WishlistPage extends Component
{
    public function removeItem(int $itemId): void
    {
        $wishlist = auth()->user()->wishlists()->first();

        $wishlist?->items()->where('id', $itemId)->delete();
    }

    public function render()
    {
        $wishlist = auth()->user()->wishlists()
            ->with(['items.product.media', 'items.productVariant'])
            ->first();

        return view('theme::pages.account.wishlist', [
            'items' => $wishlist?->items ?? collect(),
        ]);
    }
}
