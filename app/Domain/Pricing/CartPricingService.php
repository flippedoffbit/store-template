<?php

namespace App\Domain\Pricing;

use App\Domain\Pricing\Discounts\CouponEligibilityChecker;
use App\Domain\Pricing\Discounts\CouponScope;
use App\Domain\Pricing\Discounts\DiscountStrategyResolver;
use App\Domain\Pricing\Pricing\PriceResolver;
use App\Domain\Pricing\Shipping\CartValueShippingStrategy;
use App\Domain\Pricing\Shipping\FlatShippingStrategy;
use App\Domain\Pricing\Shipping\ShippingContext;
use App\Domain\Pricing\Shipping\ShippingZoneResolver;
use App\Domain\Pricing\Shipping\WeightShippingStrategy;
use App\Domain\Pricing\Tax\GstTaxStrategy;
use App\Domain\Pricing\Tax\TaxZoneResolver;
use App\Enums\ShippingStrategy as ShippingAlgorithm;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CustomerGroup;
use App\Support\Money;
use App\Support\StoreSettings;

/**
 * Orchestrates unit pricing, coupon discounting, GST, and shipping into a
 * single set of cart totals. Discount is allocated pro-rata across lines
 * (via Allocator) before tax so GST is computed on the post-discount
 * taxable value, matching standard Indian invoicing practice.
 */
class CartPricingService
{
    public function __construct(
        private readonly PriceResolver $priceResolver,
        private readonly CouponEligibilityChecker $eligibilityChecker,
        private readonly DiscountStrategyResolver $discountStrategyResolver,
        private readonly GstTaxStrategy $taxStrategy,
        private readonly TaxZoneResolver $taxZoneResolver,
        private readonly ShippingZoneResolver $shippingZoneResolver,
        private readonly FlatShippingStrategy $flatShipping,
        private readonly WeightShippingStrategy $weightShipping,
        private readonly CartValueShippingStrategy $cartValueShipping,
        private readonly StoreSettings $settings,
    ) {}

    public function price(Cart $cart, ?Address $shippingAddress = null): CartTotals
    {
        $cart->loadMissing(['items.productVariant.product.categories', 'coupon', 'user.customerGroups']);

        $customerGroup = $this->resolveCustomerGroup($cart);

        $lines = $cart->items
            ->map(fn ($item) => CartLine::fromCartItem($item, $this->priceResolver, $customerGroup))
            ->values()
            ->all();

        $subtotal = array_reduce(
            $lines,
            fn (Money $carry, CartLine $line): Money => $carry->add($line->lineSubtotal()),
            Money::zero()
        );

        [$discountTotal, $freeShipping, $eligibleIndices] = $this->resolveDiscount($cart, $lines, $subtotal);

        // Allocate the discount only across the lines the coupon actually
        // applies to. Spreading a Category/Product-scoped discount over
        // ineligible lines would move the discount onto the wrong taxable
        // base and corrupt per-line (and total) GST. Ineligible lines get a
        // zero weight so they receive no share.
        $discountShares = Allocator::proRata(
            $discountTotal->paise(),
            array_map(
                fn (int $index, CartLine $line) => in_array($index, $eligibleIndices, true)
                    ? $line->lineSubtotal()->paise()
                    : 0,
                array_keys($lines),
                $lines,
            )
        );

        $customerZone = $shippingAddress !== null
            ? $this->taxZoneResolver->resolveByStateCode($shippingAddress->state_code)
            : null;

        $lineTotals = [];
        $cgstTotal = Money::zero();
        $sgstTotal = Money::zero();
        $igstTotal = Money::zero();

        foreach ($lines as $index => $line) {
            $discountAllocated = Money::ofPaise($discountShares[$index] ?? 0);
            $taxableBase = $line->lineSubtotal()->subtract($discountAllocated);

            $tax = $this->taxStrategy->calculate($taxableBase, $line->hsnCode, $line->taxClass, $customerZone);

            $cgstTotal = $cgstTotal->add($tax->cgst);
            $sgstTotal = $sgstTotal->add($tax->sgst);
            $igstTotal = $igstTotal->add($tax->igst);

            $lineTotals[] = new LineTotal($line, $line->lineSubtotal(), $discountAllocated, $tax);
        }

        $shippingTotal = $this->resolveShipping($lines, $subtotal, $shippingAddress, $freeShipping);
        $taxTotal = $cgstTotal->add($sgstTotal)->add($igstTotal);

        // With tax-inclusive pricing the subtotal is already gross (tax lives
        // inside it) and $taxTotal is merely the GST *extracted* from it for
        // the invoice breakdown — adding it again would charge tax twice.
        $netOfDiscount = $subtotal->subtract($discountTotal)->add($shippingTotal);
        $grandTotal = $this->settings->pricesIncludeTax()
            ? $netOfDiscount
            : $netOfDiscount->add($taxTotal);

        return new CartTotals(
            subtotal: $subtotal,
            discountTotal: $discountTotal,
            shippingTotal: $shippingTotal,
            cgstTotal: $cgstTotal,
            sgstTotal: $sgstTotal,
            igstTotal: $igstTotal,
            grandTotal: $grandTotal,
            lines: $lineTotals,
        );
    }

    private function resolveCustomerGroup(Cart $cart): ?CustomerGroup
    {
        $group = $cart->user?->customerGroups->first();

        return $group ?? CustomerGroup::query()->where('is_default', true)->first();
    }

    /**
     * @param  CartLine[]  $lines
     * @return array{0: Money, 1: bool, 2: array<int, int>} discount, free-shipping flag,
     *                                                      and the indices of $lines the
     *                                                      discount is scoped to
     */
    private function resolveDiscount(Cart $cart, array $lines, Money $subtotal): array
    {
        $coupon = $cart->coupon;
        $allIndices = array_keys($lines);

        if ($coupon === null) {
            return [Money::zero(), false, $allIndices];
        }

        $eligibleLines = array_map(fn (CartLine $line) => $line->toEligibleLine(), $lines);
        $eligibility = $this->eligibilityChecker->check($coupon, $eligibleLines, $subtotal, $cart->user);

        if (! $eligibility->eligible) {
            return [Money::zero(), false, $allIndices];
        }

        $result = $this->discountStrategyResolver->resolve($coupon)->apply($coupon, $eligibleLines);

        // Determine which original line indices the coupon's scope covers so
        // the caller can confine the discount allocation to them. Object
        // identity is safe here because CouponScope filters the very same
        // EligibleLine instances we built above.
        $scoped = CouponScope::eligibleLines($coupon, $eligibleLines);
        $eligibleIndices = array_values(array_filter(
            $allIndices,
            fn (int $index) => in_array($eligibleLines[$index], $scoped, true)
        ));

        if ($eligibleIndices === []) {
            $eligibleIndices = $allIndices;
        }

        return [$result->discountAmount, $result->freeShipping, $eligibleIndices];
    }

    /**
     * @param  CartLine[]  $lines
     */
    private function resolveShipping(array $lines, Money $subtotal, ?Address $shippingAddress, bool $freeShipping): Money
    {
        if ($freeShipping || $shippingAddress === null) {
            return Money::zero();
        }

        $zone = $this->shippingZoneResolver->resolveByPincode($shippingAddress->pincode);

        if ($zone === null) {
            return Money::zero();
        }

        if ($zone->free_shipping_threshold_paise !== null && $subtotal->compareTo($zone->free_shipping_threshold_paise) >= 0) {
            return Money::zero();
        }

        $totalWeight = array_sum(array_map(fn (CartLine $line) => $line->weightGrams * $line->quantity, $lines));
        $shippingClassId = $lines[0]->shippingClassId ?? null;

        $context = new ShippingContext($subtotal, $totalWeight, $shippingClassId);

        $strategy = match ($zone->strategy) {
            ShippingAlgorithm::Flat => $this->flatShipping,
            ShippingAlgorithm::Weight => $this->weightShipping,
            ShippingAlgorithm::CartValue => $this->cartValueShipping,
        };

        return $strategy->quote($zone, $context) ?? Money::zero();
    }
}
