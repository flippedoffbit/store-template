@php
    $settings = $section->settings ?? [];
    $limit = (int) ($settings['featured_limit'] ?? 8);
    $ids = $settings['featured_product_ids'] ?? [];

    // The seeded demo data ships with an empty ids array (products didn't
    // exist yet when the section was authored) — fall back to the latest
    // published products rather than rendering nothing.
    $products = ! empty($ids)
        ? \App\Models\Product::query()->visibleInCatalog()->whereIn('id', $ids)->with('media')->take($limit)->get()
        : \App\Models\Product::query()
            ->visibleInCatalog()
            ->with('media')
            ->latest('published_at')
            ->take($limit)
            ->get();
@endphp

@if ($products->isNotEmpty())
    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <h2 class="text-lg font-semibold text-gray-900">{{ $settings['featured_heading'] ?? $section->title ?? 'Featured Products' }}</h2>

        <div class="mt-6 grid grid-cols-2 gap-6 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($products as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>
    </section>
@endif
