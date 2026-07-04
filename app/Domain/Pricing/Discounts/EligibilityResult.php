<?php

namespace App\Domain\Pricing\Discounts;

final class EligibilityResult
{
    private function __construct(
        public readonly bool $eligible,
        public readonly ?string $reason,
    ) {}

    public static function ok(): self
    {
        return new self(true, null);
    }

    public static function rejected(string $reason): self
    {
        return new self(false, $reason);
    }
}
