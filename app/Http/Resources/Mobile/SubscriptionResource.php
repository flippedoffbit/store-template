<?php

namespace App\Http\Resources\Mobile;

use App\Http\Resources\Mobile\Concerns\FormatsMoney;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Subscription
 */
class SubscriptionResource extends JsonResource
{
    use FormatsMoney;

    public function toArray(Request $request): array
    {
        return [
            'ulid' => $this->ulid,
            'status' => $this->status->value,
            'plan' => $this->whenLoaded('plan', fn () => [
                'name' => $this->plan->name,
                'billing_interval' => $this->plan->billing_interval->value,
                'price' => $this->money($this->plan->price_paise),
            ]),
            'current_period_start' => $this->current_period_start?->toIso8601String(),
            'current_period_end' => $this->current_period_end?->toIso8601String(),
            'next_billing_at' => $this->next_billing_at?->toIso8601String(),
            'cancel_at_period_end' => (bool) $this->cancel_at_period_end,
            'cycles_completed' => $this->cycles_completed,
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'quantity' => (int) $item->quantity,
                'unit_price' => $this->money($item->unit_price_paise),
                'variant' => $item->relationLoaded('productVariant') && $item->productVariant
                    ? new ProductVariantResource($item->productVariant)
                    : null,
            ])->values()),
        ];
    }
}
