<?php

namespace App\Http\Resources\Mobile;

use App\Http\Resources\Mobile\Concerns\FormatsMoney;
use App\Models\Referral;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Referral
 */
class ReferralResource extends JsonResource
{
    use FormatsMoney;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'referred_email' => $this->referred_email,
            'code' => $this->code,
            'status' => $this->status->value,
            // reward_paise is cast to a Money value object on the model (null
            // until the referral converts); money() emits {paise, formatted}.
            'reward_paise' => $this->money($this->reward_paise),
            'converted_at' => $this->converted_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
