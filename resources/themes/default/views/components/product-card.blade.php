@props(['product'])

{{-- The standard catalogue tile: image, name, price. Shared by the featured
     section, category and search grids. --}}
@php
    $image = $product->primaryImage();
@endphp

<a href="{{ route('product.show', $product->slug) }}" {{ $attributes->merge(['class' => 'rounded-lg border border-line-subtle bg-surface p-4 shadow-sm hover:shadow-md']) }}>
    <div class="aspect-square overflow-hidden rounded-md bg-surface-muted">
        @if ($image)
            <img src="{{ $image->url() }}" alt="{{ $image->alt }}" class="h-full w-full object-cover">
        @endif
    </div>
    <p class="mt-3 text-sm font-medium text-heading">{{ $product->name }}</p>
    <p class="mt-1 text-right text-sm text-body"><x-price :product="$product" /></p>
</a>
