<h1>Back in stock!</h1>

<p>{{ $subscription->productVariant->name ?? $subscription->productVariant->sku }} is back in stock.</p>

<p><a href="{{ route('product.show', $subscription->productVariant->product) }}">View product</a></p>
