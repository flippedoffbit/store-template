<div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <h1 class="text-2xl font-bold">Your cart</h1>

    @if ($this->cart->items->isEmpty())
        <div class="mt-8 rounded-lg border border-gray-200 bg-white p-10 text-center shadow-sm">
            <p class="text-sm text-gray-500">Your cart is empty.</p>
            <a
                href="{{ route('home') }}"
                wire:navigate
                class="mt-4 inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary-hover"
            >
                Continue shopping
            </a>
        </div>
    @else
        <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <div class="rounded-lg border border-gray-200 bg-white shadow-sm">
                    <ul class="divide-y divide-gray-100">
                        @foreach ($this->totals->lines as $lineTotal)
                            @php $item = $lineTotal->line->cartItem; @endphp
                            <li wire:key="cart-line-{{ $item->id }}" class="flex gap-4 p-4">
                                <div class="h-20 w-20 flex-shrink-0 overflow-hidden rounded-md border border-gray-200 bg-gray-50">
                                    @if ($item->productVariant?->image)
                                        <img
                                            src="{{ \Illuminate\Support\Facades\Storage::disk($item->productVariant->image->disk)->url($item->productVariant->image->path) }}"
                                            alt="{{ $item->productVariant->image->alt }}"
                                            class="h-full w-full object-cover"
                                        >
                                    @endif
                                </div>

                                <div class="flex flex-1 flex-col justify-between">
                                    <div class="flex justify-between gap-4">
                                        <div>
                                            <p class="text-sm font-medium text-gray-900">{{ $item->productVariant?->product?->name }}</p>
                                            @if ($item->productVariant?->name)
                                                <p class="text-xs text-gray-500">{{ $item->productVariant->name }}</p>
                                            @endif
                                            @if ($lineTotal->discountAllocated->isPositive())
                                                <p class="mt-1 text-xs text-green-600">Discount &minus;{{ $lineTotal->discountAllocated->format() }}</p>
                                            @endif
                                        </div>
                                        <p class="text-right text-sm font-medium text-gray-900">{{ $lineTotal->total()->format() }}</p>
                                    </div>

                                    <div class="mt-2 flex items-center justify-between">
                                        <div class="flex items-center gap-2">
                                            <button
                                                type="button"
                                                wire:click="updateQuantity({{ $item->id }}, {{ $item->quantity - 1 }})"
                                                class="flex h-7 w-7 items-center justify-center rounded border border-gray-300 text-sm text-gray-600 hover:bg-gray-50"
                                            >
                                                &minus;
                                            </button>
                                            <input
                                                type="number"
                                                min="0"
                                                value="{{ $item->quantity }}"
                                                wire:change="updateQuantity({{ $item->id }}, $event.target.value)"
                                                class="w-14 rounded-md border border-gray-300 px-2 py-1 text-center text-sm"
                                            >
                                            <button
                                                type="button"
                                                wire:click="updateQuantity({{ $item->id }}, {{ $item->quantity + 1 }})"
                                                class="flex h-7 w-7 items-center justify-center rounded border border-gray-300 text-sm text-gray-600 hover:bg-gray-50"
                                            >
                                                &plus;
                                            </button>
                                        </div>

                                        <button
                                            type="button"
                                            wire:click="removeItem({{ $item->id }})"
                                            class="text-xs font-medium text-gray-500 hover:text-gray-700"
                                        >
                                            Remove
                                        </button>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="mt-6 rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                    <label for="coupon-code" class="block text-sm font-medium text-gray-900">Have a coupon?</label>
                    <div class="mt-2 flex gap-2">
                        <input
                            type="text"
                            id="coupon-code"
                            wire:model="couponCode"
                            placeholder="Enter code"
                            class="flex-1 rounded-md border border-gray-300 px-3 py-2 text-sm"
                        >
                        @if ($couponApplied)
                            <button
                                type="button"
                                wire:click="removeCoupon"
                                class="inline-flex items-center justify-center rounded-md bg-white px-4 py-2 text-sm font-medium text-gray-900 border border-gray-300 hover:bg-gray-50"
                            >
                                Remove
                            </button>
                        @else
                            <button
                                type="button"
                                wire:click="applyCoupon"
                                class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary-hover"
                            >
                                Apply
                            </button>
                        @endif
                    </div>
                    @if ($couponMessage)
                        <p class="mt-2 text-sm {{ $couponApplied ? 'text-green-600' : 'text-red-600' }}">{{ $couponMessage }}</p>
                    @endif
                </div>
            </div>

            <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm lg:col-span-1">
                <h2 class="text-lg font-semibold text-gray-900">Order summary</h2>

                <dl class="mt-4 space-y-2 text-sm">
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
                        <dt class="text-gray-500">Tax</dt>
                        <dd class="text-right font-medium text-gray-900">{{ $this->totals->taxTotal()->format() }}</dd>
                    </div>

                    <div class="flex justify-between text-xs text-gray-400">
                        <dt>Shipping</dt>
                        <dd class="text-right">Calculated at checkout</dd>
                    </div>
                </dl>

                <div class="mt-4 flex justify-between border-t border-gray-200 pt-4 text-base font-semibold text-gray-900">
                    <span>Total</span>
                    <span>{{ $this->totals->grandTotal->format() }}</span>
                </div>

                <a
                    href="{{ route('checkout') }}"
                    wire:navigate
                    class="mt-6 inline-flex w-full items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary-hover"
                >
                    Proceed to checkout
                </a>
            </div>
        </div>
    @endif
</div>
