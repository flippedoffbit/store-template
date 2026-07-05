<?php

namespace App\Http\Resources\Mobile;

use App\Models\Currency;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Currency
 */
class CurrencyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'symbol' => $this->symbol,
            'rate_to_base_bps' => (int) $this->rate_to_base_bps,
            'is_base' => (bool) $this->is_base,
        ];
    }
}
