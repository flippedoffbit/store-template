<?php

namespace App\Livewire\Concerns;

/**
 * Shared line-item mutations for the storefront cart components (CartDrawer,
 * CartPage). Every mutation funnels through cartMutated(), which drops the
 * cached cart, lets the component invalidate its own derived state, and
 * broadcasts `cart-updated`. Requires the HasCart trait for `$this->cart`.
 */
trait HasCartMutations
{
    /**
     * Sets an item to an absolute quantity; a quantity of zero or less removes
     * the line entirely.
     */
    protected function setItemQuantity(int $itemId, int $quantity): void
    {
        $item = $this->cart->items()->whereKey($itemId)->first();

        if ($item === null) {
            return;
        }

        if ($quantity <= 0) {
            $item->delete();
        } else {
            $item->update(['quantity' => $quantity]);
        }

        $this->cartMutated();
    }

    /**
     * Nudges an item's quantity by $delta; decrementing to zero removes it.
     */
    protected function adjustItemQuantity(int $itemId, int $delta): void
    {
        $item = $this->cart->items()->whereKey($itemId)->first();

        if ($item === null) {
            return;
        }

        $this->setItemQuantity($itemId, $item->quantity + $delta);
    }

    protected function deleteItem(int $itemId): void
    {
        $this->cart->items()->whereKey($itemId)->delete();

        $this->cartMutated();
    }

    protected function cartMutated(): void
    {
        unset($this->cart);
        $this->invalidateCartComputeds();
        $this->dispatch('cart-updated');
    }

    /**
     * Hook for components with extra #[Computed] state derived from the cart
     * (e.g. CartPage's pricing totals) to drop it after a mutation.
     */
    protected function invalidateCartComputeds(): void
    {
        //
    }
}
