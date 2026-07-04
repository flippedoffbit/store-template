<?php

namespace App\Livewire\Concerns;

use App\Domain\Storefront\Services\CartResolver;
use App\Models\Cart;
use Livewire\Attributes\Computed;

/**
 * Applied to every storefront Livewire component that reads/mutates the
 * cart (CartDrawer, CartPage, ProductVariantPicker, Checkout). `$this->cart`
 * resolves once per request (Livewire's #[Computed] caching) via
 * CartResolver — see THEME_GUIDE.md.
 */
trait HasCart
{
    #[Computed]
    public function cart(): Cart
    {
        return app(CartResolver::class)->resolve();
    }
}
