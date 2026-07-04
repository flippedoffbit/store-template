<h1>Refund processed for order #{{ $order->number }}</h1>

<p>Your refund of {{ $refund->amount_paise->format() }} has been processed.</p>

<p>Reason: {{ $refund->reason }}</p>
