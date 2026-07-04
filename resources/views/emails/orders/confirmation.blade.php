<h1>Thanks for your order, #{{ $order->number }}!</h1>

<p>We've received your payment and your order is now being processed.</p>

<table style="width:100%; border-collapse: collapse;">
    <thead>
        <tr>
            <th style="text-align:left; border-bottom:1px solid #ddd;">Item</th>
            <th style="text-align:right; border-bottom:1px solid #ddd;">Qty</th>
            <th style="text-align:right; border-bottom:1px solid #ddd;">Total</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($order->items as $item)
            <tr>
                <td>{{ $item->name }}</td>
                <td style="text-align:right;">{{ $item->quantity }}</td>
                <td style="text-align:right;">{{ $item->line_total_paise->format() }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<p><strong>Grand total: {{ $order->grand_total_paise->format() }}</strong></p>
