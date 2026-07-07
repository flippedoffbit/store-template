<div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="lg:grid lg:grid-cols-4 lg:gap-8">
        <div class="lg:col-span-1">
            @include('theme::partials.account-nav')
        </div>

        <div class="mt-8 lg:col-span-3 lg:mt-0">
            <h1 class="text-2xl font-bold">Wishlist</h1>

            @if ($items->isEmpty())
                <div class="mt-4 rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                    <p class="text-sm text-gray-500">Your wishlist is empty. Products you save will show up here.</p>
                    <a href="{{ route('home') }}" class="mt-3 inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary-hover">
                        Continue shopping
                    </a>
                </div>
            @else
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($items as $item)
                        @php
                            $product = $item->product;
                            $image = $product?->media->firstWhere('is_primary', true) ?? $product?->media->first();
                            $price = $item->productVariant?->price_paise ?? $product?->min_price_paise;
                        @endphp

                        <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                            <div class="aspect-square w-full overflow-hidden rounded-md bg-gray-100">
                                @if ($image)
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk($image->disk)->url($image->path) }}" alt="{{ $image->alt ?? $product->name }}" class="h-full w-full object-cover">
                                @endif
                            </div>

                            <p class="mt-3 text-sm font-medium text-gray-900">
                                @if ($product)
                                    <a href="{{ route('product.show', $product) }}" class="hover:underline">{{ $product->name }}</a>
                                @else
                                    Product no longer available
                                @endif
                            </p>

                            @if ($price)
                                <p class="mt-1 text-right text-sm font-medium text-gray-900">{{ $price->format() }}</p>
                            @endif

                            <div class="mt-3">
                                <button type="button" wire:click="removeItem({{ $item->id }})" class="text-red-600 hover:text-red-800 text-sm font-medium">
                                    Remove
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
