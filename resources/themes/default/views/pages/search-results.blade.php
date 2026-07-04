<div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <h1 class="text-2xl font-bold text-gray-900">Search results</h1>

    <div class="mt-6 max-w-lg">
        <label for="results-search" class="sr-only">Search products</label>
        <input
            id="results-search"
            type="search"
            wire:model.live.debounce.300ms="query"
            placeholder="Search products&hellip;"
            class="w-full rounded-md border border-gray-300 px-4 py-2 text-sm focus:border-gray-500 focus:outline-none focus:ring-1 focus:ring-gray-500"
        >
    </div>

    @if (is_null($results))
        <p class="mt-8 text-sm text-gray-500">Type something to search our catalog.</p>
    @elseif ($results->isEmpty())
        <p class="mt-8 text-sm text-gray-500">No products found for "{{ $query }}".</p>
    @else
        <p class="mt-4 text-sm text-gray-500">{{ $results->total() }} result{{ $results->total() === 1 ? '' : 's' }} for "{{ $query }}"</p>

        <div class="mt-6 grid grid-cols-2 gap-6 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($results as $product)
                @php $image = $product->media->firstWhere('is_primary', true) ?? $product->media->first(); @endphp
                <a href="{{ route('product.show', $product->slug) }}" class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm hover:shadow-md">
                    <div class="aspect-square overflow-hidden rounded-md bg-gray-100">
                        @if ($image)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk($image->disk)->url($image->path) }}" alt="{{ $image->alt }}" class="h-full w-full object-cover">
                        @endif
                    </div>
                    <p class="mt-3 text-sm font-medium text-gray-900">{{ $product->name }}</p>
                    <p class="mt-1 text-right text-sm text-gray-700">{{ $product->min_price_paise?->format() }}</p>
                </a>
            @endforeach
        </div>

        <div class="mt-8">
            {{ $results->links() }}
        </div>
    @endif
</div>
