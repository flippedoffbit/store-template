<div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
        <h1 class="text-2xl font-bold text-gray-900">Thank you for your order</h1>
        <p class="mt-1 text-sm text-gray-500">Order number <span class="font-medium text-gray-900">{{ $order->number }}</span></p>

        <div class="mt-4 rounded-md bg-gray-50 p-4 text-sm text-gray-700">
            {{ $this->statusMessage() }}
        </div>
    </div>

    <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <div class="rounded-lg border border-gray-200 bg-white shadow-sm">
                <ul class="divide-y divide-gray-100">
                    @foreach ($order->items as $item)
                        <li class="flex justify-between gap-4 p-4">
                            <div>
                                <p class="text-sm font-medium text-gray-900">{{ $item->name }}</p>
                                @if ($item->variant_name)
                                    <p class="text-xs text-gray-500">{{ $item->variant_name }}</p>
                                @endif
                                <p class="mt-1 text-xs text-gray-500">Qty {{ $item->quantity }}</p>
                            </div>
                            <p class="text-right text-sm font-medium text-gray-900">{{ $item->line_total_paise->format() }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>

            @if ($order->addresses->isNotEmpty())
                <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach ($order->addresses as $address)
                        <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                            <p class="text-sm font-semibold text-gray-900">{{ ucfirst($address->type->value) }} address</p>
                            <p class="mt-1 text-sm text-gray-600">{{ $address->name }}</p>
                            <p class="text-sm text-gray-600">{{ $address->line1 }}</p>
                            @if ($address->line2)
                                <p class="text-sm text-gray-600">{{ $address->line2 }}</p>
                            @endif
                            <p class="text-sm text-gray-600">{{ $address->city }}, {{ $address->state }} {{ $address->pincode }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm lg:col-span-1">
            <h2 class="text-lg font-semibold text-gray-900">Order summary</h2>

            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between">
                    <dt class="text-gray-500">Subtotal</dt>
                    <dd class="text-right font-medium text-gray-900">{{ $order->items_subtotal_paise->format() }}</dd>
                </div>
                @if ($order->discount_total_paise->isPositive())
                    <div class="flex justify-between">
                        <dt class="text-gray-500">Discount</dt>
                        <dd class="text-right font-medium text-green-600">&minus;{{ $order->discount_total_paise->format() }}</dd>
                    </div>
                @endif
                <div class="flex justify-between">
                    <dt class="text-gray-500">Shipping</dt>
                    <dd class="text-right font-medium text-gray-900">{{ $order->shipping_total_paise->format() }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-500">Tax</dt>
                    <dd class="text-right font-medium text-gray-900">{{ $order->tax_total_paise->format() }}</dd>
                </div>
            </dl>

            <div class="mt-4 flex justify-between border-t border-gray-200 pt-4 text-base font-semibold text-gray-900">
                <span>Total</span>
                <span>{{ $order->grand_total_paise->format() }}</span>
            </div>

            <a
                href="{{ route('home') }}"
                wire:navigate
                class="mt-6 inline-flex w-full items-center justify-center rounded-md bg-white px-4 py-2 text-sm font-medium text-gray-900 border border-gray-300 hover:bg-gray-50"
            >
                Continue shopping
            </a>
        </div>
    </div>
</div>
