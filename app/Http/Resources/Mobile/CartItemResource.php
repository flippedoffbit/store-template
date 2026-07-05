<?php

namespace App\Http\Resources\Mobile;

use App\Http\Resources\Mobile\Concerns\FormatsMoney;
use App\Models\CartItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A cart line. `unit_price` is the add-time snapshot; authoritative pricing
 * comes from the cart `totals` block (CartPricingService re-prices live).
 *
 * @mixin CartItem
 */
class CartItemResource extends JsonResource
{
    use FormatsMoney;

    public function toArray(Request $request): array
    {
        $variant = $this->whenLoaded('productVariant');
        $product = $this->productVariant?->product;

        return [
            'id' => $this->id,
            'quantity' => $this->quantity,
            'unit_price' => $this->money($this->unit_price_paise),
            'product_variant_id' => $this->product_variant_id,
            'variant' => $this->when((bool) $this->productVariant, fn () => [
                'id' => $variant->id,
                'ulid' => $variant->ulid,
                'sku' => $variant->sku,
                'name' => $variant->name,
                'price' => $this->money($variant->price_paise),
                'available' => $variant->available(),
                'image_url' => $variant->image?->url(),
            ]),
            'product' => $this->when((bool) $product, fn () => [
                'id' => $product->id,
                'ulid' => $product->ulid,
                'name' => $product->name,
                'slug' => $product->slug,
                'primary_image_url' => $product->primaryImageUrl(),
            ]),
        ];
    }
}
