<?php

namespace App\Http\Resources\Mobile;

use App\Domain\Pricing\CartTotals;
use App\Http\Resources\Mobile\Concerns\FormatsMoney;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Wraps the immutable App\Domain\Pricing\CartTotals value object produced by
 * CartPricingService::price(). Tax/shipping are only non-zero when a shipping
 * address was supplied to the pricing call (parity with the storefront).
 *
 * @mixin CartTotals
 */
class CartTotalsResource extends JsonResource
{
    use FormatsMoney;

    public function toArray(Request $request): array
    {
        /** @var CartTotals $totals */
        $totals = $this->resource;

        return [
            'subtotal' => $this->money($totals->subtotal),
            'discount_total' => $this->money($totals->discountTotal),
            'shipping_total' => $this->money($totals->shippingTotal),
            'tax_total' => $this->money($totals->taxTotal()),
            'cgst_total' => $this->money($totals->cgstTotal),
            'sgst_total' => $this->money($totals->sgstTotal),
            'igst_total' => $this->money($totals->igstTotal),
            'grand_total' => $this->money($totals->grandTotal),
        ];
    }
}
