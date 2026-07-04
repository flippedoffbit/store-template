<div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <h1 class="text-2xl font-bold text-gray-900">{{ $category->name }}</h1>

    @if ($category->description)
        <p class="mt-2 text-sm text-gray-500">{{ $category->description }}</p>
    @endif

    <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-4">
        <aside class="lg:col-span-1">
            <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                <h2 class="text-lg font-semibold text-gray-900">Filters</h2>

                <div class="mt-4 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="min-price">Min price (₹)</label>
                        <input
                            id="min-price"
                            type="number"
                            min="0"
                            wire:model.live.debounce.400ms="minPrice"
                            class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none focus:ring-1 focus:ring-gray-500"
                        >
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="max-price">Max price (₹)</label>
                        <input
                            id="max-price"
                            type="number"
                            min="0"
                            wire:model.live.debounce.400ms="maxPrice"
                            class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none focus:ring-1 focus:ring-gray-500"
                        >
                    </div>

                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" wire:model.live="inStockOnly" class="rounded border-gray-300">
                        In stock only
                    </label>
                </div>
            </div>
        </aside>

        <div class="lg:col-span-3">
            <div class="grid grid-cols-2 gap-6 sm:grid-cols-3">
                @forelse ($this->products as $product)
                    @php $image = $product->media->firstWhere('is_primary', true) ?? $product->media->first(); @endphp
                    <a href="{{ route('product.show', $product->slug) }}" class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm hover:shadow-md">
                        <div class="aspect-square overflow-hidden rounded-md bg-gray-100">
                            @if ($image)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk($image->disk)->url($image->path) }}" alt="{{ $image->alt }}" class="h-full w-full object-cover">
                            @endif
                        </div>
                        <p class="mt-3 text-sm font-medium text-gray-900">{{ $product->name }}</p>
                        <p class="mt-1 text-right text-sm text-gray-700">
                            @if ($product->min_price_paise && $product->max_price_paise && ! $product->min_price_paise->equals($product->max_price_paise))
                                {{ $product->min_price_paise->format() }} &ndash; {{ $product->max_price_paise->format() }}
                            @else
                                {{ $product->min_price_paise?->format() }}
                            @endif
                        </p>
                    </a>
                @empty
                    <p class="col-span-full text-sm text-gray-500">No products found.</p>
                @endforelse
            </div>

            <div class="mt-8">
                {{ $this->products->links() }}
            </div>
        </div>
    </div>
</div>
