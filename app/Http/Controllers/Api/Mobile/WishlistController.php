<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\WishlistItemResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Token-based wishlist for the mobile client. View + remove mirror the Livewire
 * WishlistPage component; add is new (the web adds from product pages).
 */
class WishlistController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $wishlist = $request->user()->wishlists()
            ->with(['items.product.media', 'items.productVariant'])
            ->first();

        return WishlistItemResource::collection($wishlist?->items ?? collect());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'product_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
        ]);

        $wishlist = $request->user()->wishlists()->firstOrCreate([], ['name' => 'My Wishlist']);

        // Unique on product + variant — don't duplicate an existing entry.
        $item = $wishlist->items()->firstOrCreate(
            [
                'product_id' => $validated['product_id'],
                'product_variant_id' => $validated['product_variant_id'] ?? null,
            ],
            ['added_at' => now()],
        );

        $item->load(['product.media', 'productVariant']);

        return (new WishlistItemResource($item))->response()->setStatusCode(201);
    }

    public function destroy(Request $request, int $item): JsonResponse
    {
        $wishlist = $request->user()->wishlists()->first();

        $wishlist?->items()->where('id', $item)->delete();

        return response()->json(['message' => 'Item removed.']);
    }
}
