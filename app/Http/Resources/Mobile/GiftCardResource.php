<?php

namespace App\Http\Resources\Mobile;

use App\Http\Resources\Mobile\Concerns\FormatsMoney;
use App\Models\GiftCard;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin GiftCard
 */
class GiftCardResource extends JsonResource
{
    use FormatsMoney;

    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'balance' => $this->money($this->balance_paise),
            'status' => $this->status->value,
            'expires_at' => $this->expires_at?->toIso8601String(),
        ];
    }
}
