<?php

namespace App\Http\Resources\Mobile;

use App\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Address
 */
class AddressResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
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
            'is_default_billing' => (bool) $this->is_default_billing,
            'is_default_shipping' => (bool) $this->is_default_shipping,
        ];
    }
}
