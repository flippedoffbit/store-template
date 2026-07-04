<?php

namespace App\Livewire\Storefront;

use App\Livewire\Concerns\HasCart;
use Livewire\Attributes\On;
use Livewire\Component;

class CartDrawer extends Component
{
    use HasCart;

    public function incrementItem(int $itemId): void
    {
        $item = $this->cart->items()->whereKey($itemId)->first();

        if ($item) {
            $item->update(['quantity' => $item->quantity + 1]);
        }

        unset($this->cart);

        $this->dispatch('cart-updated');
    }

    public function decrementItem(int $itemId): void
    {
        $item = $this->cart->items()->whereKey($itemId)->first();

        if ($item === null) {
            return;
        }

        if ($item->quantity <= 1) {
            $item->delete();
        } else {
            $item->update(['quantity' => $item->quantity - 1]);
        }

        unset($this->cart);

        $this->dispatch('cart-updated');
    }

    public function removeItem(int $itemId): void
    {
        $this->cart->items()->whereKey($itemId)->delete();

        unset($this->cart);

        $this->dispatch('cart-updated');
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
