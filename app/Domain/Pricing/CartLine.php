<?php

namespace App\Domain\Pricing;

use App\Domain\Pricing\Discounts\EligibleLine;
use App\Domain\Pricing\Pricing\PriceResolver;
use App\Models\CartItem;
use App\Models\CustomerGroup;
use App\Models\HsnCode;
use App\Models\TaxClass;
use App\Support\Money;

/**
 * A cart line resolved for pricing: unit price via PriceResolver, tax
 * inputs falling back from the product to its first category when unset.
 */
final class CartLine
{
    /**
     * @param  array<int, int>  $categoryIds
     */
    public function __construct(
        public readonly CartItem $cartItem,
        public readonly int $productId,
        public readonly int $variantId,
        public readonly array $categoryIds,
        public readonly int $quantity,
        public readonly Money $unitPrice,
        public readonly bool $isOnSale,
        public readonly ?HsnCode $hsnCode,
        public readonly ?TaxClass $taxClass,
        public readonly ?int $shippingClassId,
        public readonly int $weightGrams,
    ) {}

    public function lineSubtotal(): Money
    {
        return $this->unitPrice->multiply($this->quantity);
    }

    public function toEligibleLine(): EligibleLine
    {
        return new EligibleLine(
            $this->productId,
            $this->variantId,
            $this->categoryIds,
            $this->quantity,
            $this->unitPrice,
            $this->isOnSale,
        );
    }

    public static function fromCartItem(CartItem $item, PriceResolver $priceResolver, ?CustomerGroup $group): self
    {
        $variant = $item->productVariant;
        $product = $variant->product;
        $firstCategory = $product->categories->first();

        return new self(
            cartItem: $item,
            productId: $product->id,
            variantId: $variant->id,
            categoryIds: $product->categories->pluck('id')->all(),
            quantity: $item->quantity,
            unitPrice: $priceResolver->resolve($variant, $item->quantity, $group),
            isOnSale: PriceResolver::isOnSale($variant),
            hsnCode: $product->hsnCode ?? $firstCategory?->hsnCode,
            taxClass: $product->taxClass ?? $firstCategory?->taxClass,
            shippingClassId: $product->shipping_class_id,
            weightGrams: $variant->weight_grams ?? $product->weight_grams ?? 0,
        );
    }
}
