<?php

namespace App\Domain\Pricing\Pricing;

use App\Models\CustomerGroup;
use App\Models\PriceList;
use App\Models\PriceListItem;
use App\Models\PriceTier;
use App\Models\ProductVariant;
use App\Support\Money;
use Illuminate\Support\Carbon;

/**
 * Resolves the unit price a given customer pays for a variant, in order of
 * precedence: an active price-list override, then a quantity price-tier,
 * then the variant's own effective price (its sale price when the sale
 * window is currently active, otherwise its base price).
 */
class PriceResolver
{
    public function resolve(ProductVariant $variant, int $quantity, ?CustomerGroup $group): Money
    {
        $listPrice = $this->resolveFromPriceList($variant, $group);
        if ($listPrice !== null) {
            return $listPrice;
        }

        if ($group !== null) {
            $tierPrice = $this->resolveFromPriceTier($variant, $group, $quantity);
            if ($tierPrice !== null) {
                return $tierPrice;
            }
        }

        return $this->effectivePrice($variant);
    }

    public static function isOnSale(ProductVariant $variant): bool
    {
        if ($variant->sale_price_paise === null) {
            return false;
        }

        $now = Carbon::now();

        if ($variant->sale_starts_at !== null && $now->lt($variant->sale_starts_at)) {
            return false;
        }

        if ($variant->sale_ends_at !== null && $now->gt($variant->sale_ends_at)) {
            return false;
        }

        return true;
    }

    private function resolveFromPriceList(ProductVariant $variant, ?CustomerGroup $group): ?Money
    {
        $priceLists = PriceList::query()
            ->where('is_active', true)
            ->where(function ($query) use ($group) {
                $query->whereNull('customer_group_id');
                if ($group !== null) {
                    $query->orWhere('customer_group_id', $group->id);
                }
            })
            ->orderByDesc('priority')
            ->get();

        foreach ($priceLists as $priceList) {
            $item = PriceListItem::query()
                ->where('price_list_id', $priceList->id)
                ->where('product_variant_id', $variant->id)
                ->first();

            if ($item !== null) {
                return $item->price_paise;
            }
        }

        return null;
    }

    private function resolveFromPriceTier(ProductVariant $variant, CustomerGroup $group, int $quantity): ?Money
    {
        $tier = PriceTier::query()
            ->where('product_variant_id', $variant->id)
            ->where('customer_group_id', $group->id)
            ->where('min_quantity', '<=', $quantity)
            ->orderByDesc('min_quantity')
            ->first();

        return $tier?->price_paise;
    }

    private function effectivePrice(ProductVariant $variant): Money
    {
        return self::isOnSale($variant) ? $variant->sale_price_paise : $variant->price_paise;
    }
}
