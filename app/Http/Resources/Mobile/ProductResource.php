<?php

namespace App\Http\Resources\Mobile;

use App\Http\Resources\Mobile\Concerns\FormatsMoney;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The catalog listing/detail shape. Variant matrix (defining attributes +
 * variant index) is attached by the product-detail controller under
 * `variant_picker`, not here, so this resource stays cheap for lists.
 *
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    use FormatsMoney;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ulid' => $this->ulid,
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'product_type' => $this->product_type->value,
            'short_description' => $this->short_description,
            'description' => $this->when($request->routeIs('*.products.show'), $this->description),
            'is_active' => (bool) $this->is_active,
            'is_featured' => (bool) $this->is_featured,
            'status' => $this->status->value,
            'min_price' => $this->money($this->min_price_paise),
            'max_price' => $this->money($this->max_price_paise),
            'rating_avg' => $this->rating_avg !== null ? (float) $this->rating_avg : null,
            'rating_count' => $this->rating_count,
            'primary_image_url' => $this->primaryImageUrl(),
            'brand' => new BrandResource($this->whenLoaded('brand')),
            'media' => MediaResource::collection($this->whenLoaded('media')),
            'variants' => ProductVariantResource::collection($this->whenLoaded('variants')),
            'tabs' => $this->whenLoaded('tabs', fn () => $this->tabs->map(fn ($t) => [
                'title' => $t->title,
                'content' => $t->content,
                'sort_order' => $t->sort_order,
            ])),
        ];
    }
}
