<div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="lg:grid lg:grid-cols-4 lg:gap-8">
        <div class="lg:col-span-1">
            @include('theme::partials.account-nav')
        </div>

        <div class="mt-8 lg:col-span-3 lg:mt-0">
            <h1 class="text-2xl font-bold">My account</h1>
            <p class="mt-1 text-sm text-gray-500">Welcome back, {{ auth()->user()->name }}.</p>

            <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <a href="{{ route('account.orders') }}" class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm hover:border-gray-300">
                    <p class="text-sm font-medium text-gray-900">Orders</p>
                    <p class="mt-1 text-sm text-gray-500">View your order history</p>
                </a>
                <a href="{{ route('account.profile') }}" class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm hover:border-gray-300">
                    <p class="text-sm font-medium text-gray-900">Profile</p>
                    <p class="mt-1 text-sm text-gray-500">Update your details</p>
                </a>
                <a href="{{ route('account.addresses') }}" class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm hover:border-gray-300">
                    <p class="text-sm font-medium text-gray-900">Addresses</p>
                    <p class="mt-1 text-sm text-gray-500">Manage delivery addresses</p>
                </a>
                <a href="{{ route('account.wishlist') }}" class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm hover:border-gray-300">
                    <p class="text-sm font-medium text-gray-900">Wishlist</p>
                    <p class="mt-1 text-sm text-gray-500">Products you saved</p>
                </a>
            </div>

            <div class="mt-8">
                <h2 class="text-lg font-semibold text-gray-900">Recent orders</h2>

                @if ($orders->isEmpty())
                    <div class="mt-3 rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                        <p class="text-sm text-gray-500">You haven't placed any orders yet.</p>
                    </div>
                @else
                    <div class="mt-3 overflow-hidden overflow-x-auto rounded-lg border border-gray-200 bg-white shadow-sm">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wide text-gray-500">Order</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wide text-gray-500">Date</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wide text-gray-500">Status</th>
                                    <th class="px-4 py-2 text-right text-xs font-medium uppercase tracking-wide text-gray-500">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach ($orders as $order)
                                    <tr>
                                        <td class="px-4 py-3 text-sm">
                                            <a href="{{ route('account.orders.show', $order) }}" class="font-medium text-gray-900 hover:underline">
                                                {{ $order->number }}
                                            </a>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-500">{{ $order->created_at->format('d M Y') }}</td>
                                        <td class="px-4 py-3 text-sm">
                                            @include('theme::partials.order-status-badge', ['status' => $order->status])
                                        </td>
                                        <td class="px-4 py-3 text-right text-sm font-medium text-gray-900">{{ $order->grand_total_paise->format() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        <a href="{{ route('account.orders') }}" class="text-sm font-medium text-gray-900 hover:underline">View all orders &rarr;</a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
