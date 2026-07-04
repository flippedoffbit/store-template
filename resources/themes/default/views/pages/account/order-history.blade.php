<div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="lg:grid lg:grid-cols-4 lg:gap-8">
        <div class="lg:col-span-1">
            @include('theme::partials.account-nav')
        </div>

        <div class="mt-8 lg:col-span-3 lg:mt-0">
            <h1 class="text-2xl font-bold">Order history</h1>

            @if ($orders->isEmpty())
                <div class="mt-4 rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                    <p class="text-sm text-gray-500">You haven't placed any orders yet.</p>
                </div>
            @else
                <div class="mt-4 overflow-hidden overflow-x-auto rounded-lg border border-gray-200 bg-white shadow-sm">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wide text-gray-500">Order</th>
                                <th class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wide text-gray-500">Date</th>
                                <th class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wide text-gray-500">Status</th>
                                <th class="px-4 py-2 text-right text-xs font-medium uppercase tracking-wide text-gray-500">Total</th>
                                <th class="px-4 py-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($orders as $order)
                                <tr>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $order->number }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-500">{{ $order->created_at->format('d M Y') }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        @include('theme::partials.order-status-badge', ['status' => $order->status])
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm font-medium text-gray-900">{{ $order->grand_total_paise->format() }}</td>
                                    <td class="px-4 py-3 text-right text-sm">
                                        <a href="{{ route('account.orders.show', $order) }}" class="font-medium text-gray-900 hover:underline">
                                            View
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $orders->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
