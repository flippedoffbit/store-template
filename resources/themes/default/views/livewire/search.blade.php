<div x-data="{ open: false }" @click.outside="open = false" class="relative w-full">
    <label for="storefront-search" class="sr-only">Search products</label>
    <input
        id="storefront-search"
        type="search"
        wire:model.live.debounce.300ms="query"
        x-on:focus="open = true"
        x-on:input="open = true"
        placeholder="Search products&hellip;"
        autocomplete="off"
        class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none focus:ring-1 focus:ring-gray-500"
    >

    @if (trim($query) !== '')
        <div x-show="open" x-cloak class="absolute z-20 mt-1 w-full rounded-md border border-gray-200 bg-white py-2 shadow-lg">
            @forelse ($this->results as $product)
                <a href="{{ route('product.show', $product->slug) }}" wire:navigate class="flex items-center gap-3 px-4 py-2 hover:bg-gray-50">
                    @php $image = $product->media->firstWhere('is_primary', true) ?? $product->media->first(); @endphp
                    <div class="h-10 w-10 flex-shrink-0 overflow-hidden rounded-md bg-gray-100">
                        @if ($image)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk($image->disk)->url($image->path) }}" alt="{{ $image->alt }}" class="h-full w-full object-cover">
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-gray-900">{{ $product->name }}</p>
                        <p class="text-xs text-gray-500">{{ $product->min_price_paise?->format() }}</p>
                    </div>
                </a>
            @empty
                <p class="px-4 py-2 text-sm text-gray-500">No products found for "{{ $query }}".</p>
            @endforelse

            <a href="{{ route('search', ['q' => $query]) }}" wire:navigate class="mt-1 block border-t border-gray-100 px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-50">
                See all results for "{{ $query }}"
            </a>
        </div>
    @endif
</div>
