<div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 gap-10 lg:grid-cols-2">
        <div>
            @php $primary = $product->media->firstWhere('is_primary', true) ?? $product->media->first(); @endphp
            <div class="aspect-square overflow-hidden rounded-lg border border-gray-200 bg-gray-100">
                @if ($primary)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk($primary->disk)->url($primary->path) }}" alt="{{ $primary->alt }}" class="h-full w-full object-cover">
                @endif
            </div>

            @if ($product->media->count() > 1)
                <div class="mt-4 grid grid-cols-5 gap-2">
                    @foreach ($product->media->take(5) as $media)
                        <div class="aspect-square overflow-hidden rounded-md border border-gray-200 bg-gray-100">
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk($media->disk)->url($media->path) }}" alt="{{ $media->alt }}" class="h-full w-full object-cover">
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div>
            @if ($product->brand)
                <p class="text-sm font-medium text-gray-500">{{ $product->brand->name }}</p>
            @endif

            <h1 class="text-2xl font-bold text-gray-900">{{ $product->name }}</h1>

            @if ($reviews->isNotEmpty())
                <div class="mt-2 flex items-center gap-2 text-sm text-gray-600">
                    <span class="font-medium text-gray-900">{{ number_format($reviews->avg('rating'), 1) }}</span>
                    <span>({{ $reviews->count() }} review{{ $reviews->count() === 1 ? '' : 's' }})</span>
                </div>
            @endif

            <div class="mt-4">
                @if ($product->min_price_paise && $product->max_price_paise && ! $product->min_price_paise->equals($product->max_price_paise))
                    <p class="text-xl font-semibold text-gray-900">{{ $product->min_price_paise->format() }} &ndash; {{ $product->max_price_paise->format() }}</p>
                @elseif ($product->min_price_paise)
                    <p class="text-xl font-semibold text-gray-900">{{ $product->min_price_paise->format() }}</p>
                @endif
            </div>

            @if ($product->short_description)
                <p class="mt-4 text-sm text-gray-600">{{ $product->short_description }}</p>
            @endif

            <div class="mt-6">
                <livewire:storefront.product-variant-picker :product="$product" :key="'variant-picker-'.$product->id" />
            </div>

            @if ($product->description)
                <div class="mt-8 border-t border-gray-200 pt-6">
                    <h2 class="text-lg font-semibold text-gray-900">Description</h2>
                    <div class="mt-2 text-sm text-gray-600">{{ $product->description }}</div>
                </div>
            @endif
        </div>
    </div>

    @if ($reviews->isNotEmpty())
        <div class="mt-12 border-t border-gray-200 pt-8">
            <h2 class="text-lg font-semibold text-gray-900">Reviews</h2>

            <div class="mt-4 space-y-4">
                @foreach ($reviews as $review)
                    <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-medium text-gray-900">{{ $review->title ?? 'Review' }}</p>
                            <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-800">{{ $review->rating }}/5</span>
                        </div>
                        <p class="mt-2 text-sm text-gray-600">{{ $review->body }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if ($relatedProducts->isNotEmpty())
        <div class="mt-12 border-t border-gray-200 pt-8">
            <h2 class="text-lg font-semibold text-gray-900">You may also like</h2>

            <div class="mt-4 grid grid-cols-2 gap-6 sm:grid-cols-4">
                @foreach ($relatedProducts as $related)
                    @php $relatedImage = $related->media->firstWhere('is_primary', true) ?? $related->media->first(); @endphp
                    <a href="{{ route('product.show', $related->slug) }}" class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm hover:shadow-md">
                        <div class="aspect-square overflow-hidden rounded-md bg-gray-100">
                            @if ($relatedImage)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk($relatedImage->disk)->url($relatedImage->path) }}" alt="{{ $relatedImage->alt }}" class="h-full w-full object-cover">
                            @endif
                        </div>
                        <p class="mt-3 text-sm font-medium text-gray-900">{{ $related->name }}</p>
                        <p class="mt-1 text-right text-sm text-gray-700">{{ $related->min_price_paise?->format() }}</p>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>
