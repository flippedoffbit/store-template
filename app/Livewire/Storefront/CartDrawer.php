<?php

namespace App\Livewire\Storefront;

use App\Livewire\Concerns\HasCart;
use App\Livewire\Concerns\HasCartMutations;
use Livewire\Attributes\On;
use Livewire\Component;

class CartDrawer extends Component
{
    use HasCart;
    use HasCartMutations;

    public function incrementItem(int $itemId): void
    {
        $this->adjustItemQuantity($itemId, 1);
    }

    public function decrementItem(int $itemId): void
    {
        $this->adjustItemQuantity($itemId, -1);
    }

    public function removeItem(int $itemId): void
    {
        $this->deleteItem($itemId);
    }

    #[On('cart-updated')]
    public function refreshCart(): void
    {
        unset($this->cart);
    }

    public function render()
    {
        return view('theme::livewire.cart-drawer');
    }
}
