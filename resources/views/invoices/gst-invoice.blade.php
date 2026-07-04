<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: sans-serif; font-size: 12px; color: #111; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; }
        th { background: #f3f3f3; }
        .text-right { text-align: right; }
        .totals td { border: none; }
        h1 { font-size: 18px; }
        .addresses { display: flex; justify-content: space-between; margin-top: 16px; }
        .addresses > div { width: 48%; }
    </style>
</head>
<body>
    <h1>Tax Invoice</h1>
    <p>
        Invoice number: {{ $invoiceNumber }}<br>
        Invoice date: {{ now()->toFormattedDateString() }}<br>
        Order number: {{ $order->number }}
    </p>

    <div>
        <strong>{{ $settings->companyName() }}</strong><br>
        @if ($settings->companyGstin())GSTIN: {{ $settings->companyGstin() }}<br>@endif
        {{ $settings->companyAddressLine1() }}<br>
        @if ($settings->companyAddressLine2()){{ $settings->companyAddressLine2() }}<br>@endif
        {{ $settings->companyCity() }} {{ $settings->companyPincode() }}
    </div>

    <div class="addresses">
        <div>
            <strong>Bill to</strong><br>
            @if ($billingAddress)
                {{ $billingAddress->name }}<br>
                {{ $billingAddress->line1 }}<br>
                @if ($billingAddress->line2){{ $billingAddress->line2 }}<br>@endif
                {{ $billingAddress->city }}, {{ $billingAddress->state }} {{ $billingAddress->pincode }}<br>
                @if ($billingAddress->gstin)GSTIN: {{ $billingAddress->gstin }}@endif
            @endif
        </div>
        <div>
            <strong>Ship to</strong><br>
            @if ($shippingAddress)
                {{ $shippingAddress->name }}<br>
                {{ $shippingAddress->line1 }}<br>
                @if ($shippingAddress->line2){{ $shippingAddress->line2 }}<br>@endif
                {{ $shippingAddress->city }}, {{ $shippingAddress->state }} {{ $shippingAddress->pincode }}
            @endif
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>HSN</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Rate</th>
                <th class="text-right">CGST</th>
                <th class="text-right">SGST</th>
                <th class="text-right">IGST</th>
                <th class="text-right">Line total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->hsn_code }}</td>
                    <td class="text-right">{{ $item->quantity }}</td>
                    <td class="text-right">{{ $item->unit_price_paise->format() }}</td>
                    <td class="text-right">{{ $item->cgst_paise?->format() ?? '-' }}</td>
                    <td class="text-right">{{ $item->sgst_paise?->format() ?? '-' }}</td>
                    <td class="text-right">{{ $item->igst_paise?->format() ?? '-' }}</td>
                    <td class="text-right">{{ $item->line_total_paise->format() }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td class="text-right">Subtotal</td><td class="text-right">{{ $order->items_subtotal_paise->format() }}</td></tr>
        <tr><td class="text-right">Discount</td><td class="text-right">{{ $order->discount_total_paise->format() }}</td></tr>
        <tr><td class="text-right">Shipping</td><td class="text-right">{{ $order->shipping_total_paise->format() }}</td></tr>
        <tr><td class="text-right">Tax</td><td class="text-right">{{ $order->tax_total_paise->format() }}</td></tr>
        <tr><td class="text-right"><strong>Grand total</strong></td><td class="text-right"><strong>{{ $order->grand_total_paise->format() }}</strong></td></tr>
    </table>
</body>
</html>
