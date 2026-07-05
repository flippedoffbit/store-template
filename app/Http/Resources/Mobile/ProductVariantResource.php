<?php

namespace App\Http\Resources\Mobile;

use App\Http\Resources\Mobile\Concerns\FormatsMoney;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ProductVariant
 */
class ProductVariantResource extends JsonResource
{
    use FormatsMoney;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ulid' => $this->ulid,
            'sku' => $this->sku,
            'name' => $this->name,
            'price' => $this->money($this->price_paise),
            'compare_at_price' => $this->money($this->compare_at_price_paise),
            'sale_price' => $this->money($this->sale_price_paise),
            'is_active' => (bool) $this->is_active,
            'available' => $this->available(),
            'image_url' => $this->image?->url(),
            'attribute_values' => $this->whenLoaded('attributeValues', fn () => $this->attributeValues->map(fn ($v) => [
                'attribute_id' => $v->pivot->attribute_id,
                'attribute_value_id' => $v->id,
                'value' => $v->value,
                'label' => $v->label,
                'color_hex' => $v->color_hex,
                'image_path' => $v->image_path,
            ])->values()),
        ];
    }
}
