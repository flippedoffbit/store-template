@php
    $billingAddress = $order->addresses->firstWhere('type', \App\Enums\OrderAddressType::Billing);
    $shippingAddress = $order->addresses->firstWhere('type', \App\Enums\OrderAddressType::Shipping);
@endphp

<div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="lg:grid lg:grid-cols-4 lg:gap-8">
        <div class="lg:col-span-1">
            @include('theme::partials.account-nav')
        </div>

        <div class="mt-8 lg:col-span-3 lg:mt-0">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h1 class="text-2xl font-bold">Order {{ $order->number }}</h1>
                @include('theme::partials.order-status-badge', ['status' => $order->status])
            </div>
            <p class="mt-1 text-sm text-gray-500">Placed on {{ $order->created_at->format('d M Y, h:i A') }}</p>

            @if ($order->meta['invoice_path'] ?? null)
                <p class="mt-2">
                    <a href="{{ route('account.orders.invoice', $order) }}" class="text-sm font-medium text-gray-900 hover:underline">Download invoice</a>
                </p>
            @endif

            <div class="mt-6 rounded-lg border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wide text-gray-500">Item</th>
                            <th class="px-4 py-2 text-right text-xs font-medium uppercase tracking-wide text-gray-500">Qty</th>
                            <th class="px-4 py-2 text-right text-xs font-medium uppercase tracking-wide text-gray-500">Unit price</th>
                            <th class="px-4 py-2 text-right text-xs font-medium uppercase tracking-wide text-gray-500">Line total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="px-4 py-3 text-sm text-gray-900">
                                    {{ $item->name }}
                                    @if ($item->sku)
                                        <span class="block text-xs text-gray-400">SKU: {{ $item->sku }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right text-sm text-gray-500">{{ $item->quantity }}</td>
                                <td class="px-4 py-3 text-right text-sm text-gray-500">{{ $item->unit_price_paise->format() }}</td>
                                <td class="px-4 py-3 text-right text-sm font-medium text-gray-900">{{ $item->line_total_paise->format() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="divide-y divide-gray-200 border-t border-gray-200">
                        <tr>
                            <td colspan="3" class="px-4 py-2 text-right text-sm text-gray-500">Subtotal</td>
                            <td class="px-4 py-2 text-right text-sm text-gray-900">{{ $order->items_subtotal_paise->format() }}</td>
                        </tr>
                        @if ($order->discount_total_paise->paise() > 0)
                            <tr>
                                <td colspan="3" class="px-4 py-2 text-right text-sm text-gray-500">Discount</td>
                                <td class="px-4 py-2 text-right text-sm text-gray-900">-{{ $order->discount_total_paise->format() }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td colspan="3" class="px-4 py-2 text-right text-sm text-gray-500">Shipping</td>
                            <td class="px-4 py-2 text-right text-sm text-gray-900">{{ $order->shipping_total_paise->format() }}</td>
                        </tr>
                        <tr>
                            <td colspan="3" class="px-4 py-2 text-right text-sm text-gray-500">Tax</td>
                            <td class="px-4 py-2 text-right text-sm text-gray-900">{{ $order->tax_total_paise->format() }}</td>
                        </tr>
                        <tr>
                            <td colspan="3" class="px-4 py-2 text-right text-sm font-semibold text-gray-900">Grand total</td>
                            <td class="px-4 py-2 text-right text-sm font-semibold text-gray-900">{{ $order->grand_total_paise->format() }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                    <h2 class="text-sm font-semibold text-gray-900">Billing address</h2>
                    @if ($billingAddress)
                        <p class="mt-2 text-sm text-gray-500">
                            {{ $billingAddress->name }}<br>
                            {{ $billingAddress->line1 }}<br>
                            @if ($billingAddress->line2)
                                {{ $billingAddress->line2 }}<br>
                            @endif
                            {{ $billingAddress->city }}, {{ $billingAddress->state }} {{ $billingAddress->pincode }}<br>
                            {{ $billingAddress->country }}
                            @if ($billingAddress->phone)
                                <br>{{ $billingAddress->phone }}
                            @endif
                        </p>
                    @else
                        <p class="mt-2 text-sm text-gray-500">No billing address on file.</p>
                    @endif
                </div>

                <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                    <h2 class="text-sm font-semibold text-gray-900">Shipping address</h2>
                    @if ($shippingAddress)
                        <p class="mt-2 text-sm text-gray-500">
                            {{ $shippingAddress->name }}<br>
                            {{ $shippingAddress->line1 }}<br>
                            @if ($shippingAddress->line2)
                                {{ $shippingAddress->line2 }}<br>
                            @endif
                            {{ $shippingAddress->city }}, {{ $shippingAddress->state }} {{ $shippingAddress->pincode }}<br>
                            {{ $shippingAddress->country }}
                            @if ($shippingAddress->phone)
                                <br>{{ $shippingAddress->phone }}
                            @endif
                        </p>
                    @else
                        <p class="mt-2 text-sm text-gray-500">No shipping address on file.</p>
                    @endif
                </div>
            </div>

            <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                    <h2 class="text-sm font-semibold text-gray-900">Payment</h2>
                    @if ($order->payments->isEmpty())
                        <p class="mt-2 text-sm text-gray-500">No payment attempts recorded.</p>
                    @else
                        <ul class="mt-2 space-y-2">
                            @foreach ($order->payments as $payment)
                                <li class="flex items-center justify-between text-sm">
                                    <span class="text-gray-500">{{ $payment->gateway_code }} &middot; {{ str($payment->state->value)->replace('_', ' ')->title() }}</span>
                                    <span class="font-medium text-gray-900">{{ $payment->amount_paise->format() }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    <p class="mt-3 text-sm font-medium {{ $order->isPaid() ? 'text-green-700' : 'text-yellow-700' }}">
                        {{ $order->isPaid() ? 'Paid' : 'Not yet paid' }}
                    </p>
                </div>

                <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                    <h2 class="text-sm font-semibold text-gray-900">Shipment</h2>
                    @if ($order->shipments->isEmpty())
                        <p class="mt-2 text-sm text-gray-500">Not shipped yet.</p>
                    @else
                        <ul class="mt-2 space-y-2">
                            @foreach ($order->shipments as $shipment)
                                <li class="text-sm text-gray-500">
                                    {{ $shipment->carrier ?? 'Carrier TBD' }}
                                    @if ($shipment->tracking_number)
                                        &middot; {{ $shipment->tracking_number }}
                                    @endif
                                    @if ($shipment->status)
                                        &middot; {{ str($shipment->status)->replace('_', ' ')->title() }}
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <div class="mt-6">
                <a href="{{ route('account.orders') }}" class="text-sm font-medium text-gray-900 hover:underline">&larr; Back to orders</a>
            </div>
        </div>
    </div>
</div>
