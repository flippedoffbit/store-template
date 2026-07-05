<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\OrderResource;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Account-scoped order history — mirrors Livewire OrderHistory/OrderShow and
 * OrderInvoiceController. Distinct from the checkout/status Api\OrderController;
 * every action asserts the order belongs to the authenticated user.
 */
class OrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = $request->user()->orders()->latest()->paginate(10);

        return OrderResource::collection($orders);
    }

    public function show(Request $request, Order $order): OrderResource
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        $order->loadMissing(['items', 'addresses', 'payments', 'shipments']);

        return new OrderResource($order);
    }

    public function invoice(Request $request, Order $order): StreamedResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        $path = $order->meta['invoice_path'] ?? null;

        abort_if($path === null, 404, 'Invoice not generated yet.');

        return Storage::disk('local')->download($path, "invoice-{$order->number}.pdf");
    }
}
