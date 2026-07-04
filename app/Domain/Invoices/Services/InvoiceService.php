<?php

namespace App\Domain\Invoices\Services;

use App\Enums\OrderAddressType;
use App\Models\Order;
use App\Support\StoreSettings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class InvoiceService
{
    public function __construct(
        private readonly GstInvoiceNumberGenerator $numberGenerator,
        private readonly StoreSettings $settings,
    ) {}

    /**
     * Renders and stores the GST invoice PDF, stamping the order with its
     * invoice number/path — called once per order (idempotency is the
     * caller's job, see GenerateOrderInvoiceJob).
     */
    public function generate(Order $order): string
    {
        $invoiceNumber = $this->numberGenerator->generate();

        $pdf = Pdf::loadView('invoices.gst-invoice', [
            'order' => $order->loadMissing(['items', 'addresses']),
            'billingAddress' => $order->addresses->firstWhere('type', OrderAddressType::Billing),
            'shippingAddress' => $order->addresses->firstWhere('type', OrderAddressType::Shipping),
            'invoiceNumber' => $invoiceNumber,
            'settings' => $this->settings,
        ]);

        $path = "invoices/{$order->ulid}.pdf";
        Storage::disk('local')->put($path, $pdf->output());

        $order->forceFill([
            'meta' => [
                ...($order->meta ?? []),
                'invoice_number' => $invoiceNumber,
                'invoice_path' => $path,
                'invoice_generated_at' => now()->toIso8601String(),
            ],
        ])->saveQuietly();

        return $path;
    }
}
