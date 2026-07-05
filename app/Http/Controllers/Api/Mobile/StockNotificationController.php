<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Enums\StockNotificationStatus;
use App\Http\Controllers\Controller;
use App\Models\StockNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Back-in-stock notification sign-up, mirroring
 * ProductVariantPicker::subscribeToStock(). Idempotent per
 * (variant, email, pending) so repeat submissions don't stack.
 */
class StockNotificationController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'email' => ['required', 'email'],
        ]);

        $notification = StockNotification::firstOrCreate(
            [
                'product_variant_id' => $data['product_variant_id'],
                'email' => $data['email'],
                'status' => StockNotificationStatus::Pending,
            ],
            ['user_id' => $request->user()?->id],
        );

        return response()->json(
            ['message' => 'You will be notified when this item is back in stock.'],
            $notification->wasRecentlyCreated ? 201 : 200,
        );
    }
}
