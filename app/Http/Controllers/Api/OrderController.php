<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $userId = $request->attributes->get('apiCredential')->user_id;

        $orders = Order::query()
            ->where('user_id', $userId)
            ->latest()
            ->paginate(50);

        return OrderResource::collection($orders);
    }

    public function show(Request $request, Order $order): OrderResource
    {
        $userId = $request->attributes->get('apiCredential')->user_id;

        abort_unless($order->user_id === $userId, 403);

        return new OrderResource($order->load('items'));
    }
}
