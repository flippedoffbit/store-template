<div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <h1 class="text-2xl font-bold">Checkout</h1>

    <nav class="mt-6 flex items-center gap-2 text-sm font-medium text-gray-500">
        <span class="{{ $step === 1 ? 'text-gray-900' : '' }}">1. Contact &amp; address</span>
        <span>&rarr;</span>
        <span class="{{ $step === 2 ? 'text-gray-900' : '' }}">2. Payment</span>
        <span>&rarr;</span>
        <span class="{{ $step === 3 ? 'text-gray-900' : '' }}">3. Review</span>
    </nav>

    <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-3">
        <div class="lg:col-span-2">
            @if ($step === 1)
                <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-semibold text-gray-900">Contact information</h2>
                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Email</label>
                            <input type="email" wire:model="email" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                            @error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Phone</label>
                            <input type="text" wire:model="phone" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                            @error('phone')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <h2 class="mt-8 text-lg font-semibold text-gray-900">Billing address</h2>
                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-sm font-medium text-gray-700">Full name</label>
                            <input type="text" wire:model="billingName" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                            @error('billingName')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-sm font-medium text-gray-700">Address line 1</label>
                            <input type="text" wire:model="billingLine1" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                            @error('billingLine1')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-sm font-medium text-gray-700">Address line 2</label>
                            <input type="text" wire:model="billingLine2" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">City</label>
                            <input type="text" wire:model="billingCity" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                            @error('billingCity')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">State</label>
                            <input type="text" wire:model="billingState" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                            @error('billingState')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">State code</label>
                            <input type="text" wire:model="billingStateCode" placeholder="e.g. 27" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Pincode</label>
                            <input type="text" wire:model="billingPincode" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                            @error('billingPincode')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">GSTIN (optional)</label>
                            <input type="text" wire:model="billingGstin" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                        </div>
                    </div>

                    <label class="mt-6 flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" wire:model.live="shipToBillingAddress" class="rounded border-gray-300 text-gray-900 focus:ring-gray-900">
                        Ship to the same address
                    </label>

                    @unless ($shipToBillingAddress)
                        <h2 class="mt-8 text-lg font-semibold text-gray-900">Shipping address</h2>
                        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label class="mb-1 block text-sm font-medium text-gray-700">Full name</label>
                                <input type="text" wire:model="shippingName" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                                @error('shippingName')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label class="mb-1 block text-sm font-medium text-gray-700">Address line 1</label>
                                <input type="text" wire:model="shippingLine1" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                                @error('shippingLine1')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label class="mb-1 block text-sm font-medium text-gray-700">Address line 2</label>
                                <input type="text" wire:model="shippingLine2" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">City</label>
                                <input type="text" wire:model="shippingCity" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                                @error('shippingCity')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">State</label>
                                <input type="text" wire:model="shippingState" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                                @error('shippingState')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">State code</label>
                                <input type="text" wire:model="shippingStateCode" placeholder="e.g. 27" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Pincode</label>
                                <input type="text" wire:model="shippingPincode" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                                @error('shippingPincode')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    @endunless

                    <div class="mt-6">
                        <button type="button" wire:click="goToStep(2)" class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary-hover">
                            Continue to payment
                        </button>
                    </div>
                </div>
            @elseif ($step === 2)
                <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-semibold text-gray-900">Payment method</h2>

                    <div class="mt-4 space-y-3">
                        @foreach ($this->paymentGateways as $gateway)
                            <label class="flex items-center gap-3 rounded-md border border-gray-200 p-3 text-sm hover:bg-gray-50">
                                <input type="radio" wire:model="paymentGatewayId" value="{{ $gateway->id }}" class="text-gray-900 focus:ring-gray-900">
                                {{ $gateway->display_name }}
                            </label>
                        @endforeach
                    </div>
                    @error('paymentGatewayId')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror

                    <div class="mt-6 flex gap-3">
                        <button type="button" wire:click="$set('step', 1)" class="inline-flex items-center justify-center rounded-md bg-white px-4 py-2 text-sm font-medium text-gray-900 border border-gray-300 hover:bg-gray-50">
                            Back
                        </button>
                        <button type="button" wire:click="goToStep(3)" class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary-hover">
                            Review order
                        </button>
                    </div>
                </div>
            @else
                <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-semibold text-gray-900">Review your order</h2>

                    <ul class="mt-4 divide-y divide-gray-100">
                        @foreach ($this->cart->items as $item)
                            <li class="flex justify-between py-3 text-sm">
                                <span>{{ $item->productVariant?->product?->name }} &times; {{ $item->quantity }}</span>
                                <span class="font-medium text-gray-900">{{ $item->unit_price_paise->multiply($item->quantity)->format() }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-4 rounded-md bg-gray-50 p-4 text-sm text-gray-700">
                        <p class="font-medium text-gray-900">Shipping to</p>
                        <p>{{ $this->shippingAddressData()['name'] }}</p>
                        <p>{{ $this->shippingAddressData()['line1'] }}</p>
                        <p>{{ $this->shippingAddressData()['city'] }}, {{ $this->shippingAddressData()['state'] }} {{ $this->shippingAddressData()['pincode'] }}</p>
                    </div>

                    <div class="mt-4">
                        <label class="mb-1 block text-sm font-medium text-gray-700">Order notes (optional)</label>
                        <textarea wire:model="customerNote" rows="2" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm"></textarea>
                    </div>

                    <div class="mt-6 flex gap-3">
                        <button type="button" wire:click="$set('step', 2)" class="inline-flex items-center justify-center rounded-md bg-white px-4 py-2 text-sm font-medium text-gray-900 border border-gray-300 hover:bg-gray-50">
                            Back
                        </button>
                        <button type="button" wire:click="placeOrder" wire:loading.attr="disabled" class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary-hover disabled:opacity-50">
                            Place order
                        </button>
                    </div>
                </div>
            @endif
        </div>

        <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm lg:col-span-1">
            <h2 class="text-lg font-semibold text-gray-900">Order summary</h2>

            <ul class="mt-4 space-y-2 text-sm text-gray-600">
                @foreach ($this->cart->items as $item)
                    <li class="flex justify-between">
                        <span>{{ $item->productVariant?->product?->name }} &times; {{ $item->quantity }}</span>
                        <span>{{ $item->unit_price_paise->multiply($item->quantity)->format() }}</span>
                    </li>
                @endforeach
            </ul>

            <div class="mt-4 border-t border-gray-200 pt-4">
                <label for="checkout-coupon-code" class="block text-sm font-medium text-gray-900">Coupon code</label>
                <div class="mt-2 flex gap-2">
                    <input type="text" id="checkout-coupon-code" wire:model="couponCode" class="flex-1 rounded-md border border-gray-300 px-3 py-2 text-sm">
                    <button type="button" wire:click="applyCoupon" class="inline-flex items-center justify-center rounded-md bg-white px-3 py-2 text-sm font-medium text-gray-900 border border-gray-300 hover:bg-gray-50">
                        Apply
                    </button>
                </div>
                @if ($couponMessage)
                    <p class="mt-2 text-sm text-gray-600">{{ $couponMessage }}</p>
                @endif
            </div>

            <div class="mt-4 border-t border-gray-200 pt-4">
                <label for="checkout-gift-card-code" class="block text-sm font-medium text-gray-900">Gift card</label>
                @auth
                    <div class="mt-2 flex gap-2">
                        <input type="text" id="checkout-gift-card-code" wire:model="giftCardCode" placeholder="Gift card code" class="flex-1 rounded-md border border-gray-300 px-3 py-2 text-sm">
                        <button type="button" wire:click="applyGiftCard" class="inline-flex items-center justify-center rounded-md bg-white px-3 py-2 text-sm font-medium text-gray-900 border border-gray-300 hover:bg-gray-50">
                            Redeem
                        </button>
                    </div>
                    <p class="mt-1 text-xs text-muted">The card's balance is added to your store credit and applied below.</p>
                @else
                    <p class="mt-2 text-sm text-muted">
                        <a href="{{ route('login') }}" class="font-medium text-primary hover:text-primary-hover">Sign in</a>
                        to redeem a gift card — the balance is saved to your account as store credit.
                    </p>
                @endauth
                @if ($giftCardMessage)
                    <p class="mt-2 text-sm text-gray-600">{{ $giftCardMessage }}</p>
                @endif
            </div>

            <dl class="mt-4 space-y-2 border-t border-gray-200 pt-4 text-sm">
                <div class="flex justify-between">
                    <dt class="text-gray-500">Subtotal</dt>
                    <dd class="text-right font-medium text-gray-900">{{ $this->totals->subtotal->format() }}</dd>
                </div>
                @if ($this->totals->discountTotal->isPositive())
                    <div class="flex justify-between">
                        <dt class="text-gray-500">Discount</dt>
                        <dd class="text-right font-medium text-green-600">&minus;{{ $this->totals->discountTotal->format() }}</dd>
                    </div>
                @endif
                <div class="flex justify-between">
                    <dt class="text-gray-500">Shipping</dt>
                    <dd class="text-right font-medium text-gray-900">{{ $this->totals->shippingTotal->format() }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-500">Tax</dt>
                    <dd class="text-right font-medium text-gray-900">{{ $this->totals->taxTotal()->format() }}</dd>
                </div>
            </dl>

            <div class="mt-4 flex justify-between border-t border-gray-200 pt-4 text-base font-semibold text-gray-900">
                <span>Total</span>
                <span>{{ $this->totals->grandTotal->format() }}</span>
            </div>

            @if ($this->storeCreditBalance->isPositive())
                <div class="mt-4 border-t border-line-subtle pt-4">
                    <label class="flex items-start gap-2 text-sm">
                        <input type="checkbox" wire:model.live="useStoreCredit" class="mt-0.5 rounded border-line text-primary focus:ring-primary">
                        <span class="text-body">
                            Use store credit
                            <span class="text-muted">({{ $this->storeCreditBalance->format() }} available)</span>
                        </span>
                    </label>

                    @if ($this->storeCreditApplied->isPositive())
                        <dl class="mt-3 space-y-2 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-muted">Store credit applied</dt>
                                <dd class="text-right font-medium text-success-strong">&minus;{{ $this->storeCreditApplied->format() }}</dd>
                            </div>
                            <div class="flex justify-between text-base font-semibold text-heading">
                                <dt>Amount due</dt>
                                <dd>{{ $this->amountDue->format() }}</dd>
                            </div>
                        </dl>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
