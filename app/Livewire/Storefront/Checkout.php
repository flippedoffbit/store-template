<?php

namespace App\Livewire\Storefront;

use App\Domain\Orders\Services\CheckoutService;
use App\Domain\Pricing\CartPricingService;
use App\Domain\Pricing\CartTotals;
use App\Domain\Wallet\Services\GiftCardRedemptionService;
use App\Domain\Wallet\Services\WalletService;
use App\Livewire\Concerns\HasCart;
use App\Models\Address;
use App\Models\Coupon;
use App\Models\GiftCard;
use App\Models\PaymentGateway;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('theme::layouts.app')]
class Checkout extends Component
{
    use HasCart;

    public int $step = 1;

    public string $email = '';

    public string $phone = '';

    public string $billingName = '';

    public string $billingLine1 = '';

    public string $billingLine2 = '';

    public string $billingCity = '';

    public string $billingState = '';

    public string $billingStateCode = '';

    public string $billingPincode = '';

    public string $billingGstin = '';

    public bool $shipToBillingAddress = true;

    public string $shippingName = '';

    public string $shippingLine1 = '';

    public string $shippingLine2 = '';

    public string $shippingCity = '';

    public string $shippingState = '';

    public string $shippingStateCode = '';

    public string $shippingPincode = '';

    public ?int $paymentGatewayId = null;

    public string $couponCode = '';

    public ?string $couponMessage = null;

    public string $giftCardCode = '';

    public ?string $giftCardMessage = null;

    public ?string $customerNote = null;

    public bool $useStoreCredit = true;

    public function mount(): void
    {
        if ($this->cart->items->isEmpty()) {
            $this->redirect(route('cart'));

            return;
        }

        if (auth()->check()) {
            $user = auth()->user();
            $this->email = $user->email ?? '';
            $this->phone = $user->phone ?? '';
            $this->billingName = $user->name ?? '';
            $this->billingGstin = $user->gstin ?? '';
        }

        $this->couponCode = $this->cart->coupon?->code ?? '';
        $this->paymentGatewayId = $this->paymentGateways->first()?->id;
    }

    #[Computed]
    public function paymentGateways(): Collection
    {
        return PaymentGateway::query()->where('is_enabled', true)->orderBy('sort_order')->get();
    }

    /**
     * @return array{name: string, line1: string, line2: ?string, city: string, state: string, state_code: ?string, pincode: string, phone: ?string, gstin: ?string}
     */
    public function billingAddressData(): array
    {
        return [
            'name' => $this->billingName,
            'line1' => $this->billingLine1,
            'line2' => $this->billingLine2 !== '' ? $this->billingLine2 : null,
            'city' => $this->billingCity,
            'state' => $this->billingState,
            'state_code' => $this->billingStateCode !== '' ? $this->billingStateCode : null,
            'pincode' => $this->billingPincode,
            'phone' => $this->phone !== '' ? $this->phone : null,
            'gstin' => $this->billingGstin !== '' ? $this->billingGstin : null,
        ];
    }

    /**
     * @return array{name: string, line1: string, line2: ?string, city: string, state: string, state_code: ?string, pincode: string, phone: ?string}
     */
    public function shippingAddressData(): array
    {
        if ($this->shipToBillingAddress) {
            return $this->billingAddressData();
        }

        return [
            'name' => $this->shippingName,
            'line1' => $this->shippingLine1,
            'line2' => $this->shippingLine2 !== '' ? $this->shippingLine2 : null,
            'city' => $this->shippingCity,
            'state' => $this->shippingState,
            'state_code' => $this->shippingStateCode !== '' ? $this->shippingStateCode : null,
            'pincode' => $this->shippingPincode,
            'phone' => $this->phone !== '' ? $this->phone : null,
        ];
    }

    #[Computed]
    public function totals(): CartTotals
    {
        return app(CartPricingService::class)->price($this->cart, new Address($this->shippingAddressData()));
    }

    /**
     * The signed-in shopper's store-credit balance (zero for guests).
     */
    #[Computed]
    public function storeCreditBalance(): Money
    {
        $user = auth()->user();

        return $user !== null ? app(WalletService::class)->balanceFor($user) : Money::zero();
    }

    /**
     * How much store credit will actually be applied — capped at the order
     * total — and what's left for the card after it. Display-only; the server
     * re-derives these authoritatively at placeOrder time.
     */
    #[Computed]
    public function storeCreditApplied(): Money
    {
        if (! $this->useStoreCredit) {
            return Money::zero();
        }

        $balance = $this->storeCreditBalance();
        $total = $this->totals()->grandTotal;

        return $balance->lessThan($total) ? $balance : $total;
    }

    #[Computed]
    public function amountDue(): Money
    {
        return $this->totals()->grandTotal->subtract($this->storeCreditApplied());
    }

    /**
     * @return array<string, string>
     */
    protected function addressRules(): array
    {
        $rules = [
            'email' => 'required|email',
            'billingName' => 'required|string|max:255',
            'billingLine1' => 'required|string|max:255',
            'billingCity' => 'required|string|max:255',
            'billingState' => 'required|string|max:255',
            'billingPincode' => 'required|string|max:12',
        ];

        if (! $this->shipToBillingAddress) {
            $rules = [...$rules,
                'shippingName' => 'required|string|max:255',
                'shippingLine1' => 'required|string|max:255',
                'shippingCity' => 'required|string|max:255',
                'shippingState' => 'required|string|max:255',
                'shippingPincode' => 'required|string|max:12',
            ];
        }

        return $rules;
    }

    public function applyCoupon(): void
    {
        $coupon = Coupon::query()->where('code', $this->couponCode)->first();

        if ($coupon === null) {
            $this->couponMessage = 'That coupon code could not be found.';

            return;
        }

        $this->cart->coupon_id = $coupon->id;
        $this->cart->save();

        unset($this->cart);
        unset($this->totals);

        $this->couponMessage = 'Coupon applied.';
    }

    /**
     * Redeem a gift card straight from checkout. The card's balance becomes
     * wallet store credit (GiftCardRedemptionService — same path the mobile
     * API uses), which is then applied to this order via "use store credit".
     */
    public function applyGiftCard(GiftCardRedemptionService $giftCards): void
    {
        $this->giftCardMessage = null;

        if (! auth()->check()) {
            $this->giftCardMessage = 'Please sign in to redeem a gift card — the balance is saved to your account as store credit.';

            return;
        }

        $code = trim($this->giftCardCode);

        if ($code === '') {
            $this->giftCardMessage = 'Enter a gift card code.';

            return;
        }

        $rateLimitKey = 'gift-card-redeem:'.auth()->id();

        if (RateLimiter::tooManyAttempts($rateLimitKey, 10)) {
            $this->giftCardMessage = 'Too many attempts. Please wait a minute and try again.';

            return;
        }

        RateLimiter::hit($rateLimitKey, 60);

        $card = GiftCard::query()->where('code', $code)->first();

        if ($card === null) {
            $this->giftCardMessage = 'That gift card code could not be found.';

            return;
        }

        try {
            $result = $giftCards->redeemToWallet($card, auth()->user());
        } catch (\InvalidArgumentException|\RuntimeException $e) {
            $this->giftCardMessage = $e->getMessage();

            return;
        }

        $this->giftCardCode = '';
        $this->useStoreCredit = true;
        unset($this->storeCreditBalance, $this->storeCreditApplied, $this->amountDue);

        $this->giftCardMessage = "Gift card redeemed — {$result['credited']->format()} added to your store credit.";
    }

    public function goToStep(int $step): void
    {
        if ($step >= 2) {
            $this->validate($this->addressRules());
        }

        if ($step >= 3) {
            $this->validate(['paymentGatewayId' => 'required|integer']);
        }

        $this->step = $step;
    }

    public function placeOrder(CheckoutService $checkoutService): void
    {
        $rateLimitKey = 'checkout-place-order:'.(auth()->id() ?? request()->ip());

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            session()->flash('error', 'Too many attempts. Please wait '.RateLimiter::availableIn($rateLimitKey).' seconds and try again.');

            return;
        }

        RateLimiter::hit($rateLimitKey, 60);

        $this->validate([...$this->addressRules(), 'paymentGatewayId' => 'required|exists:payment_gateways,id']);

        $gateway = PaymentGateway::query()->findOrFail($this->paymentGatewayId);

        $order = $checkoutService->checkout(
            cart: $this->cart,
            email: $this->email,
            billingAddress: $this->billingAddressData(),
            shippingAddress: $this->shippingAddressData(),
            gateway: $gateway,
            phone: $this->phone !== '' ? $this->phone : null,
            customerNote: $this->customerNote !== null && $this->customerNote !== '' ? $this->customerNote : null,
            useStoreCredit: $this->useStoreCredit,
        );

        $this->redirect(route('orders.confirmation', ['order' => $order]));
    }

    public function render()
    {
        return view('theme::pages.checkout');
    }
}
