<?php

namespace App\Http\Resources\Mobile;

use App\Domain\Pricing\CartTotals;
use App\Models\Cart;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The cart envelope. `cart_token` is only meaningful for guests (the value a
 * client resends via X-Cart-Token); it is null for authenticated carts, which
 * resolve by identity. Optionally carries a priced `totals` block when the
 * controller ran CartPricingService.
 *
 * @mixin Cart
 */
class CartResource extends JsonResource
{
    /**
     * @var CartTotals|null
     */
    private $totals;

    public function withTotals(?CartTotals $totals): self
    {
        $this->totals = $totals;

        return $this;
    }

    public function toArray(Request $request): array
    {
        return [
            'ulid' => $this->ulid,
            'cart_token' => $this->user_id === null ? $this->session_token : null,
            'currency' => $this->currency,
            'coupon_code' => $this->coupon?->code,
            'item_count' => $this->whenLoaded('items', fn () => $this->items->sum('quantity')),
            'items' => CartItemResource::collection($this->whenLoaded('items')),
            'totals' => $this->totals !== null
                ? new CartTotalsResource($this->totals)
                : null,
        ];
    }
}
