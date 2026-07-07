@props(['product'])

{{-- Renders a product's price: a range when its variants span one, otherwise
     the single "from" price. Outputs plain text so the caller controls the
     wrapping element and typography. --}}
@php
    $min = $product->min_price_paise;
    $max = $product->max_price_paise;
@endphp

@if ($min && $max && ! $min->equals($max)){{ $min->format() }} &ndash; {{ $max->format() }}@elseif ($min){{ $min->format() }}@endif
