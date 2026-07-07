<div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <h1 class="text-2xl font-bold text-gray-900">{{ $category->name }}</h1>

    @if ($category->description)
        <p class="mt-2 text-sm text-gray-500">{{ $category->description }}</p>
    @endif

    <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-4" x-data="{ filtersOpen: false }">
        <aside class="lg:col-span-1">
            {{-- On phones the whole sidebar collapses behind this toggle. --}}
            <button
                type="button"
                @click="filtersOpen = !filtersOpen"
                class="flex w-full items-center justify-between rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm font-semibold text-gray-900 shadow-sm lg:hidden"
                :aria-expanded="filtersOpen"
            >
                <span class="inline-flex items-center gap-2">
                    @include('theme::partials.icon', ['name' => 'funnel', 'class' => 'h-4 w-4'])
                    Filters
                    @if ($this->activeFilterCount > 0)
                        <span class="rounded-full bg-primary px-2 py-0.5 text-xs font-medium text-primary-foreground">{{ $this->activeFilterCount }}</span>
                    @endif
                </span>
                @include('theme::partials.icon', ['name' => 'chevron-down', 'class' => 'h-4 w-4', 'pack' => 'mini'])
            </button>

            {{-- x-show drives the phone toggle; lg:block! (important) overrides
                 its inline display:none so the sidebar is always visible from lg up. --}}
            <div x-show="filtersOpen" class="mt-3 rounded-lg border border-gray-200 bg-white p-4 shadow-sm lg:mt-0 lg:block!">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-gray-900">Filters</h2>
                    @if ($this->activeFilterCount > 0)
                        <button type="button" wire:click="clearFilters" class="text-sm font-medium text-primary hover:text-primary-hover">
                            Clear all
                        </button>
                    @endif
                </div>

                <div class="mt-4 space-y-6">
                    <div>
                        <h3 class="text-sm font-semibold text-gray-900">Price (₹)</h3>
                        <div class="mt-2 flex items-center gap-2">
                            <label class="sr-only" for="min-price">Min price (₹)</label>
                            <input
                                id="min-price"
                                type="number"
                                min="0"
                                placeholder="Min"
                                wire:model.live.debounce.400ms="minPrice"
                                class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none focus:ring-1 focus:ring-gray-500"
                            >
                            <span class="text-muted">–</span>
                            <label class="sr-only" for="max-price">Max price (₹)</label>
                            <input
                                id="max-price"
                                type="number"
                                min="0"
                                placeholder="Max"
                                wire:model.live.debounce.400ms="maxPrice"
                                class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none focus:ring-1 focus:ring-gray-500"
                            >
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" wire:model.live="inStockOnly" class="rounded border-gray-300 text-primary focus:ring-primary">
                        In stock only
                    </label>

                    @if (count($this->facets['brands']) > 1)
                        <div>
                            <h3 class="text-sm font-semibold text-gray-900">Brand</h3>
                            <ul class="mt-2 space-y-1.5">
                                @foreach ($this->facets['brands'] as $brand)
                                    <li wire:key="brand-{{ $brand->id }}">
                                        <label class="flex cursor-pointer items-center gap-2 text-sm text-gray-700">
                                            <input
                                                type="checkbox"
                                                wire:click="toggleBrand('{{ $brand->slug }}')"
                                                @checked(in_array($brand->slug, $selectedBrands, true))
                                                class="rounded border-gray-300 text-primary focus:ring-primary"
                                            >
                                            <span class="flex-1">{{ $brand->name }}</span>
                                            <span class="text-xs text-muted">{{ $brand->product_count }}</span>
                                        </label>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @foreach ($this->facets['attributes'] as $attribute)
                        <div wire:key="attr-{{ $attribute['id'] }}">
                            <h3 class="text-sm font-semibold text-gray-900">{{ $attribute['name'] }}</h3>
                            <ul class="mt-2 space-y-1.5">
                                @foreach ($attribute['values'] as $value)
                                    <li wire:key="attr-value-{{ $value->value_id }}">
                                        <label class="flex cursor-pointer items-center gap-2 text-sm text-gray-700">
                                            <input
                                                type="checkbox"
                                                wire:click="toggleValue({{ $value->value_id }})"
                                                @checked(in_array($value->value_id, array_map(intval(...), $selectedValues), true))
                                                class="rounded border-gray-300 text-primary focus:ring-primary"
                                            >
                                            @if ($value->color_hex)
                                                <span class="h-4 w-4 rounded-full border border-line" style="background-color: {{ $value->color_hex }}"></span>
                                            @endif
                                            <span class="flex-1">{{ $value->label ?? $value->value }}</span>
                                            <span class="text-xs text-muted">{{ $value->product_count }}</span>
                                        </label>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>
        </aside>

        <div class="lg:col-span-3">
            <div class="flex items-center justify-between gap-4">
                <p class="text-sm text-muted" aria-live="polite">
                    {{ $this->products->total() }} {{ Str::plural('product', $this->products->total()) }}
                </p>
                <label class="flex items-center gap-2 text-sm text-body">
                    <span class="hidden sm:inline">Sort by</span>
                    <select wire:model.live="sort" class="rounded-md border border-gray-300 px-2 py-1.5 text-sm focus:border-gray-500 focus:outline-none focus:ring-1 focus:ring-gray-500">
                        <option value="">Newest</option>
                        <option value="price_asc">Price: low to high</option>
                        <option value="price_desc">Price: high to low</option>
                    </select>
                </label>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-6 sm:grid-cols-3" wire:loading.class="opacity-50">
                @forelse ($this->products as $product)
                    <x-product-card :product="$product" />
                @empty
                    <div class="col-span-full rounded-lg border border-dashed border-line bg-surface-muted p-8 text-center">
                        <p class="text-sm text-body">No products match these filters.</p>
                        @if ($this->activeFilterCount > 0)
                            <button type="button" wire:click="clearFilters" class="mt-2 text-sm font-medium text-primary hover:text-primary-hover">
                                Clear all filters
                            </button>
                        @endif
                    </div>
                @endforelse
            </div>

            <div class="mt-8">
                {{ $this->products->links() }}
            </div>
        </div>
    </div>
</div>
