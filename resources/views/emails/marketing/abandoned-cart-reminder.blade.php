<h1>Still thinking it over?</h1>

<p>You left some items in your cart. Here's what's waiting for you:</p>

<ul>
    @foreach ($abandonedCart->cart->items as $item)
        <li>{{ $item->productVariant->name ?? $item->productVariant->sku }} &times; {{ $item->quantity }}</li>
    @endforeach
</ul>

<p><a href="{{ $recoveryUrl }}">Resume your cart</a></p>
