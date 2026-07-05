<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\ReviewResource;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Product-scoped reviews. Reads expose only approved reviews; submissions are
 * created in the Pending state for moderation and auto-flag verified
 * purchases by matching a paid order line for the authenticated user.
 */
class ReviewController extends Controller
{
    /**
     * Order states that count as a completed ("paid-ish") purchase for the
     * verified-purchase badge.
     */
    private const PAID_STATUSES = [
        OrderStatus::Paid,
        OrderStatus::Processing,
        OrderStatus::Shipped,
        OrderStatus::Delivered,
        OrderStatus::PartiallyRefunded,
    ];

    public function index(Product $product): AnonymousResourceCollection
    {
        $reviews = $product->reviews()
            ->where('status', ReviewStatus::Approved)
            ->with('user', 'images')
            ->latest()
            ->paginate(10);

        return ReviewResource::collection($reviews);
    }

    public function store(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:5000'],
        ]);

        $user = $request->user();

        $orderItem = OrderItem::query()
            ->where('product_id', $product->id)
            ->whereHas('order', fn ($q) => $q
                ->where('user_id', $user->id)
                ->whereIn('status', self::PAID_STATUSES))
            ->latest('id')
            ->first();

        $review = $product->reviews()->create([
            'user_id' => $user->id,
            'order_item_id' => $orderItem?->id,
            'rating' => $data['rating'],
            'title' => $data['title'] ?? null,
            'body' => $data['body'] ?? null,
            'status' => ReviewStatus::Pending,
            'is_verified_purchase' => $orderItem !== null,
        ]);

        $review->load('user', 'images');

        return (new ReviewResource($review))->response()->setStatusCode(201);
    }
}
