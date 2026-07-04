@php
    $settings = $section->settings ?? [];
    $limit = (int) ($settings['featured_limit'] ?? 8);
    $ids = $settings['featured_product_ids'] ?? [];

    // The seeded demo data ships with an empty ids array (products didn't
    // exist yet when the section was authored) — fall back to the latest
    // published products rather than rendering nothing.
    $products = ! empty($ids)
        ? \App\Models\Product::query()->whereIn('id', $ids)->where('is_active', true)->with('media')->take($limit)->get()
        : \App\Models\Product::query()
            ->where('is_active', true)
            ->where('status', \App\Enums\ProductStatus::Published)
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
    </section>
@endif
