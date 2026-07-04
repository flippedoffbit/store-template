<?php

namespace App\Domain\Inventory\Exceptions;

use App\Models\ProductVariant;
use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public static function forVariant(ProductVariant $variant, int $requested, int $available): self
    {
        return new self(
            "Insufficient stock for variant #{$variant->id} ({$variant->sku}): requested {$requested}, available {$available}."
        );
    }
}
