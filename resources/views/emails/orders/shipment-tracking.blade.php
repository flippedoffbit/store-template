<h1>Your order #{{ $order->number }} has shipped</h1>

<p>Carrier: {{ $shipment->carrier ?? 'N/A' }}</p>

@if ($shipment->tracking_number)
    <p>Tracking number: {{ $shipment->tracking_number }}</p>
@endif

@if ($shipment->tracking_url)
    <p><a href="{{ $shipment->tracking_url }}">Track your package</a></p>
@endif
