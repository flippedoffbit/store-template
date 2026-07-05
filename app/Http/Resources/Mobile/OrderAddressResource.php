<?php

namespace App\Http\Resources\Mobile;

use App\Models\OrderAddress;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin OrderAddress
 */
class OrderAddressResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'type' => $this->type instanceof \BackedEnum ? $this->type->value : $this->type,
            'name' => $this->name,
            'line1' => $this->line1,
            'line2' => $this->line2,
            'city' => $this->city,
            'state' => $this->state,
            'state_code' => $this->state_code,
            'pincode' => $this->pincode,
            'country' => $this->country,
            'phone' => $this->phone,
            'gstin' => $this->gstin,
        ];
    }
}
