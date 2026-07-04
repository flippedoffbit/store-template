<?php

namespace App\Livewire\Storefront;

use App\Domain\Pricing\CartPricingService;
use App\Domain\Pricing\CartTotals;
use App\Livewire\Concerns\HasCart;
use App\Models\Coupon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('theme::layouts.app')]
class CartPage extends Component
{
    use HasCart;

    public string $couponCode = '';

    public ?string $couponMessage = null;

    public bool $couponApplied = false;

    public function mount(): void
    {
        $this->couponApplied = $this->cart->coupon_id !== null;
        $this->couponCode = $this->cart->coupon?->code ?? '';
    }

    public function updateQuantity(int $itemId, int $quantity): void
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

        unset($this->cart);
        unset($this->totals);

        $this->dispatch('cart-updated');
    }

    public function removeItem(int $itemId): void
    {
        $this->cart->items()->whereKey($itemId)->delete();

        unset($this->cart);
        unset($this->totals);

        $this->dispatch('cart-updated');
    }

    public function applyCoupon(): void
    {
        $this->couponMessage = null;

        $coupon = Coupon::query()->where('code', $this->couponCode)->first();

        if ($coupon === null) {
            $this->couponApplied = false;
            $this->couponMessage = 'That coupon code could not be found.';

            return;
        }

        $this->cart->coupon_id = $coupon->id;
        $this->cart->save();

        unset($this->cart);
        unset($this->totals);

        $this->couponApplied = true;
        $this->couponMessage = 'Coupon applied.';

        $this->dispatch('cart-updated');
    }

    public function removeCoupon(): void
    {
        $this->cart->coupon_id = null;
        $this->cart->save();

        unset($this->cart);
        unset($this->totals);

        $this->couponCode = '';
        $this->couponApplied = false;
        $this->couponMessage = null;

        $this->dispatch('cart-updated');
    }

    #[Computed]
    public function totals(): CartTotals
    {
        return app(CartPricingService::class)->price($this->cart);
    }

    public function render()
    {
        return view('theme::pages.cart');
    }
}
