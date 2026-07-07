<div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <h1 class="text-2xl font-bold text-gray-900">{{ trim($query) !== '' ? 'Search results' : 'Shop All' }}</h1>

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

    @if ($results->isEmpty())
        <p class="mt-8 text-sm text-gray-500">
            @if (trim($query) !== '') No products found for "{{ $query }}". @else No products yet. @endif
        </p>
    @else
        <p class="mt-4 text-sm text-gray-500">
            @if (trim($query) !== '')
                {{ $results->total() }} result{{ $results->total() === 1 ? '' : 's' }} for "{{ $query }}"
            @else
                {{ $results->total() }} product{{ $results->total() === 1 ? '' : 's' }}
            @endif
        </p>

        <div class="mt-6 grid grid-cols-2 gap-6 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($results as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>

        <div class="mt-8">
            {{ $results->links() }}
        </div>
    @endif
</div>
