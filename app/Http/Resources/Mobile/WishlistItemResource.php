<?php

namespace App\Http\Resources\Mobile;

use App\Models\WishlistItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin WishlistItem
 */
class WishlistItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'added_at' => $this->added_at?->toIso8601String(),
            'product' => new ProductResource($this->whenLoaded('product')),
            'variant' => $this->productVariant
                ? new ProductVariantResource($this->productVariant)
                : null,
        ];
    }
}
