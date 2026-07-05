<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\OrderResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Account dashboard summary — mirrors the Livewire Account\Overview component:
 * the five most recent orders plus a couple of counts.
 */
class OverviewController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'recent_orders' => OrderResource::collection(
                $user->orders()->latest()->take(5)->get()
            ),
            'order_count' => $user->orders()->count(),
            'wishlist_count' => $user->wishlists()->withCount('items')->first()?->items_count ?? 0,
        ]);
    }
}
