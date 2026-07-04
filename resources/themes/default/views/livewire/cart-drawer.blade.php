@php
    $items = $this->cart->items;
    $itemCount = $items->sum('quantity');
    $subtotal = $items->reduce(
        fn ($carry, $item) => $carry->add($item->unit_price_paise->multiply($item->quantity)),
        \App\Support\Money::zero()
    );
@endphp

<div x-data="{ open: false }" @cart-updated.window="open = true" class="relative">
    <button
        type="button"
        @click="open = true"
        class="relative inline-flex items-center rounded-md p-2 text-gray-700 hover:text-gray-900"
        aria-label="Open cart"
    >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 1.94-4.706 2.436-7.183.075-.371-.194-.717-.573-.717H5.106M7.5 14.25L5.106 5.272M7.5 14.25L5.25 18M17.25 18a1.5 1.5 0 100 3 1.5 1.5 0 000-3zM9 18a1.5 1.5 0 100 3 1.5 1.5 0 000-3z" />
        </svg>

        @if ($itemCount > 0)
            <span class="absolute -right-1 -top-1 flex h-5 w-5 items-center justify-center rounded-full bg-gray-900 text-xs font-medium text-white">
                {{ $itemCount }}
            </span>
        @endif
    </button>

    <div x-show="open" x-cloak style="display: none;" class="relative z-50">
        <div
            x-show="open"
            x-transition:enter="ease-in-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in-out duration-300"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="open = false"
            class="fixed inset-0 bg-gray-500/75"
        ></div>

        <div class="fixed inset-0 overflow-hidden">
            <div class="absolute inset-0 overflow-hidden">
                <div class="pointer-events-none fixed inset-y-0 right-0 flex max-w-full pl-10">
                    <div
                        x-show="open"
                        x-transition:enter="transform transition ease-in-out duration-300"
                        x-transition:enter-start="translate-x-full"
                        x-transition:enter-end="translate-x-0"
                        x-transition:leave="transform transition ease-in-out duration-300"
                        x-transition:leave-start="translate-x-0"
                        x-transition:leave-end="translate-x-full"
                        @click.away="open = false"
                        class="pointer-events-auto w-screen max-w-md"
                    >
                        <div class="flex h-full flex-col overflow-y-scroll bg-white shadow-xl">
                            <div class="flex items-start justify-between border-b border-gray-200 px-4 py-4">
                                <h2 class="text-lg font-semibold text-gray-900">Your cart</h2>
                                <button type="button" @click="open = false" class="text-gray-400 hover:text-gray-500" aria-label="Close cart">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>

                            <div class="flex-1 overflow-y-auto px-4 py-4">
                                @forelse ($items as $item)
                                    <div wire:key="cart-drawer-item-{{ $item->id }}" class="flex gap-4 border-b border-gray-100 py-4 last:border-0">
                                        <div class="h-16 w-16 flex-shrink-0 overflow-hidden rounded-md border border-gray-200 bg-gray-50">
                                            @if ($item->productVariant?->image)
                                                <img
                                                    src="{{ \Illuminate\Support\Facades\Storage::disk($item->productVariant->image->disk)->url($item->productVariant->image->path) }}"
                                                    alt="{{ $item->productVariant->image->alt }}"
                                                    class="h-full w-full object-cover"
                                                >
                                            @endif
                                        </div>

                                        <div class="flex flex-1 flex-col">
                                            <div class="flex justify-between text-sm font-medium text-gray-900">
                                                <span>{{ $item->productVariant?->product?->name }}</span>
                                                <span>{{ $item->unit_price_paise->multiply($item->quantity)->format() }}</span>
                                            </div>

                                            @if ($item->productVariant?->name)
                                                <p class="mt-1 text-xs text-gray-500">{{ $item->productVariant->name }}</p>
                                            @endif

                                            <div class="mt-2 flex items-center justify-between">
                                                <div class="flex items-center gap-2">
                                                    <button
                                                        type="button"
                                                        wire:click="decrementItem({{ $item->id }})"
                                                        class="flex h-6 w-6 items-center justify-center rounded border border-gray-300 text-sm text-gray-600 hover:bg-gray-50"
                                                    >
                                                        &minus;
                                                    </button>
                                                    <span class="w-6 text-center text-sm">{{ $item->quantity }}</span>
                                                    <button
                                                        type="button"
                                                        wire:click="incrementItem({{ $item->id }})"
                                                        class="flex h-6 w-6 items-center justify-center rounded border border-gray-300 text-sm text-gray-600 hover:bg-gray-50"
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
                                    </div>
                                @empty
                                    <p class="py-8 text-center text-sm text-gray-500">Your cart is empty.</p>
                                @endforelse
                            </div>

                            @if ($items->isNotEmpty())
                                <div class="border-t border-gray-200 px-4 py-4">
                                    <div class="flex justify-between text-base font-medium text-gray-900">
                                        <span>Subtotal</span>
                                        <span>{{ $subtotal->format() }}</span>
                                    </div>
                                    <p class="mt-1 text-xs text-gray-500">Shipping and taxes calculated at checkout.</p>
                                    <a
                                        href="{{ route('cart') }}"
                                        wire:navigate
                                        class="mt-4 inline-flex w-full items-center justify-center rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700"
                                    >
                                        View cart
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
