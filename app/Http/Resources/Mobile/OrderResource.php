<?php

namespace App\Http\Resources\Mobile;

use App\Http\Resources\Mobile\Concerns\FormatsMoney;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    use FormatsMoney;

    public function toArray(Request $request): array
    {
        return [
            'ulid' => $this->ulid,
            'number' => $this->number,
            'status' => $this->status->value,
            'currency' => $this->currency,
            'created_via' => $this->created_via->value,
            'email' => $this->email,
            'phone' => $this->phone,
            'shipping_method' => $this->shipping_method,
            'coupon_code' => $this->coupon_code,
            'customer_note' => $this->customer_note,
            'is_editable' => (bool) $this->is_editable,
            'totals' => [
                'items_subtotal' => $this->money($this->items_subtotal_paise),
                'discount_total' => $this->money($this->discount_total_paise),
                'shipping_total' => $this->money($this->shipping_total_paise),
                'tax_total' => $this->money($this->tax_total_paise),
                'fee_total' => $this->money($this->fee_total_paise),
                'grand_total' => $this->money($this->grand_total_paise),
                'paid_total' => $this->money($this->paid_total_paise),
                'refunded_total' => $this->money($this->refunded_total_paise),
            ],
            'placed_at' => $this->placed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'addresses' => OrderAddressResource::collection($this->whenLoaded('addresses')),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'shipments' => ShipmentResource::collection($this->whenLoaded('shipments')),
        ];
    }
}
