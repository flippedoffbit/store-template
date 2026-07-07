<?php

namespace App\Livewire\Storefront;

use App\Domain\Pricing\CartPricingService;
use App\Domain\Pricing\CartTotals;
use App\Livewire\Concerns\HasCart;
use App\Livewire\Concerns\HasCartMutations;
use App\Models\Coupon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('theme::layouts.app')]
class CartPage extends Component
{
    use HasCart;
    use HasCartMutations;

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
        $this->setItemQuantity($itemId, $quantity);
    }

    public function removeItem(int $itemId): void
    {
        $this->deleteItem($itemId);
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

        $this->couponApplied = true;
        $this->couponMessage = 'Coupon applied.';

        $this->cartMutated();
    }

    public function removeCoupon(): void
    {
        $this->cart->coupon_id = null;
        $this->cart->save();

        $this->couponCode = '';
        $this->couponApplied = false;
        $this->couponMessage = null;

        $this->cartMutated();
    }

    #[Computed]
    public function totals(): CartTotals
    {
        return app(CartPricingService::class)->price($this->cart);
    }

    protected function invalidateCartComputeds(): void
    {
        unset($this->totals);
    }

    public function render()
    {
        return view('theme::pages.cart');
    }
}
