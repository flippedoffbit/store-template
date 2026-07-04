<h1>There was a problem with your payment</h1>

<p>Your payment attempt for order #{{ $order->number }} did not go through.</p>

@if ($payment?->failure_reason)
    <p>Reason: {{ $payment->failure_reason }}</p>
@endif

<p>You can try again from your order history, or contact us if you need help.</p>
