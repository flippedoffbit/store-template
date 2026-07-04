<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OrderInvoiceController extends Controller
{
    public function __invoke(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        $path = $order->meta['invoice_path'] ?? null;

        abort_if($path === null, 404, 'Invoice not generated yet.');

        return Storage::disk('local')->download($path, "invoice-{$order->number}.pdf");
    }
}
