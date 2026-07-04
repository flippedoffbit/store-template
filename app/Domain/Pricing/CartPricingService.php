<?php

namespace App\Domain\Pricing;

use App\Domain\Pricing\Discounts\CouponEligibilityChecker;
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

        [$discountTotal, $freeShipping] = $this->resolveDiscount($cart, $lines, $subtotal);

        $discountShares = Allocator::proRata(
            $discountTotal->paise(),
            array_map(fn (CartLine $line) => $line->lineSubtotal()->paise(), $lines)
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
        $grandTotal = $subtotal->subtract($discountTotal)->add($shippingTotal)->add($taxTotal);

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
     * @return array{0: Money, 1: bool}
     */
    private function resolveDiscount(Cart $cart, array $lines, Money $subtotal): array
    {
        $coupon = $cart->coupon;

        if ($coupon === null) {
            return [Money::zero(), false];
        }

        $eligibleLines = array_map(fn (CartLine $line) => $line->toEligibleLine(), $lines);
        $eligibility = $this->eligibilityChecker->check($coupon, $eligibleLines, $subtotal, $cart->user);

        if (! $eligibility->eligible) {
            return [Money::zero(), false];
        }

        $result = $this->discountStrategyResolver->resolve($coupon)->apply($coupon, $eligibleLines);

        return [$result->discountAmount, $result->freeShipping];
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
