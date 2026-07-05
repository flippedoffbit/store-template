<?php

namespace App\Http\Resources\Mobile;

use App\Http\Resources\Mobile\Concerns\FormatsMoney;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin OrderItem
 */
class OrderItemResource extends JsonResource
{
    use FormatsMoney;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'product_variant_id' => $this->product_variant_id,
            'name' => $this->name,
            'variant_name' => $this->variant_name,
            'sku' => $this->sku,
            'image_url' => $this->image_path ? Storage::url($this->image_path) : null,
            'hsn_code' => $this->hsn_code,
            'quantity' => $this->quantity,
            'unit_price' => $this->money($this->unit_price_paise),
            'line_subtotal' => $this->money($this->line_subtotal_paise),
            'discount' => $this->money($this->discount_paise),
            'tax' => $this->money($this->tax_paise),
            'line_total' => $this->money($this->line_total_paise),
            'attributes' => $this->attributes_snapshot,
        ];
    }
}
