<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'short_description' => $this->short_description,
            'sku' => $this->sku,
            'min_price_paise' => $this->min_price_paise?->paise(),
            'max_price_paise' => $this->max_price_paise?->paise(),
            'status' => $this->status->value,
            'is_active' => $this->is_active,
        ];
    }
}
