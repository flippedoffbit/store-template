<?php

namespace App\Jobs;

use App\Domain\Invoices\Services\InvoiceService;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Idempotent by design: no-ops if the order is gone or already has an
 * invoice — safe to retry.
 */
class GenerateOrderInvoiceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly int $orderId) {}

    public function handle(InvoiceService $invoiceService): void
    {
        $order = Order::find($this->orderId);

        if ($order === null || filled($order->meta['invoice_path'] ?? null)) {
            return;
        }

        $invoiceService->generate($order);
    }
}
