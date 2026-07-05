<?php

namespace App\Http\Resources\Mobile;

use App\Http\Resources\Mobile\Concerns\FormatsMoney;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Payment
 */
class PaymentResource extends JsonResource
{
    use FormatsMoney;

    public function toArray(Request $request): array
    {
        return [
            'ulid' => $this->ulid,
            'gateway_code' => $this->gateway_code,
            'state' => $this->state->value,
            'amount' => $this->money($this->amount_paise),
            'is_partial' => (bool) $this->is_partial,
            'gateway_order_id' => $this->gateway_order_id,
            'gateway_payment_id' => $this->gateway_payment_id,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'failure_reason' => $this->failure_reason,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
