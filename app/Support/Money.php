<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * An immutable amount of Indian Rupees, always represented internally as
 * signed integer paise. Never construct this from a float — floats cannot
 * represent paise exactly and silently corrupt money math.
 */
final class Money
{
    private function __construct(private readonly int $paise) {}

    public static function ofPaise(int $paise): self
    {
        return new self($paise);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    /**
     * Parse a decimal rupee string (e.g. "1234.56", "-5", "10.5") into paise
     * without ever passing the value through a float.
     */
    public static function ofRupees(string $rupees): self
    {
        if (! preg_match('/^(-?)(\d+)(?:\.(\d{1,2}))?$/', trim($rupees), $matches)) {
            throw new InvalidArgumentException("Invalid rupee amount: \"{$rupees}\"");
        }

        [, $sign, $whole, $fraction] = $matches + [3 => ''];
        $fraction = str_pad($fraction, 2, '0');

        $paise = ((int) $whole) * 100 + (int) $fraction;

        return new self($sign === '-' ? -$paise : $paise);
    }

    public function paise(): int
    {
        return $this->paise;
    }

    public function add(self $other): self
    {
        return new self($this->paise + $other->paise);
    }

    public function subtract(self $other): self
    {
        return new self($this->paise - $other->paise);
    }

    public function negate(): self
    {
        return new self(-$this->paise);
    }

    /**
     * Scale by an exact integer factor (e.g. line quantity) — safe because
     * paise are already the smallest unit, so no rounding is involved.
     */
    public function multiply(int $factor): self
    {
        return new self($this->paise * $factor);
    }

    public function abs(): self
    {
        return new self(abs($this->paise));
    }

    /**
     * Scale by basis points (1800 = 18%), rounding half away from zero.
     * Used for tax/discount/rate calculations — never multiply by a float.
     */
    public function multiplyByBps(int $bps): self
    {
        $product = $this->paise * $bps;
        $rounded = intdiv(abs($product) * 2 + 10000, 20000);

        return new self($product < 0 ? -$rounded : $rounded);
    }

    public function isZero(): bool
    {
        return $this->paise === 0;
    }

    public function isPositive(): bool
    {
        return $this->paise > 0;
    }

    public function isNegative(): bool
    {
        return $this->paise < 0;
    }

    public function equals(self $other): bool
    {
        return $this->paise === $other->paise;
    }

    public function compareTo(self $other): int
    {
        return $this->paise <=> $other->paise;
    }

    public function greaterThan(self $other): bool
    {
        return $this->compareTo($other) > 0;
    }

    public function lessThan(self $other): bool
    {
        return $this->compareTo($other) < 0;
    }

    /**
     * Plain decimal string, e.g. "1234.56", "-5.00". No currency symbol or
     * thousands separator — use format() for a display string.
     */
    public function toRupeesString(): string
    {
        $sign = $this->paise < 0 ? '-' : '';
        $absPaise = abs($this->paise);

        return sprintf('%s%d.%02d', $sign, intdiv($absPaise, 100), $absPaise % 100);
    }

    public function format(): string
    {
        $sign = $this->paise < 0 ? '-' : '';
        $absPaise = abs($this->paise);
        $rupees = intdiv($absPaise, 100);
        $paise = $absPaise % 100;

        return sprintf("%s\u{20b9}%s.%02d", $sign, $this->groupIndianDigits((string) $rupees), $paise);
    }

    /**
     * Indian numbering groups the last 3 digits, then pairs from the right
     * (e.g. 1234567 -> "12,34,567"), unlike the international 3-digit grouping.
     */
    private function groupIndianDigits(string $digits): string
    {
        if (strlen($digits) <= 3) {
            return $digits;
        }

        $lastThree = substr($digits, -3);
        $remaining = substr($digits, 0, -3);

        $groups = [];
        while (strlen($remaining) > 2) {
            $groups[] = substr($remaining, -2);
            $remaining = substr($remaining, 0, -2);
        }
        if ($remaining !== '') {
            $groups[] = $remaining;
        }

        return implode(',', array_reverse($groups)).','.$lastThree;
    }

    public function __toString(): string
    {
        return $this->toRupeesString();
    }
}
