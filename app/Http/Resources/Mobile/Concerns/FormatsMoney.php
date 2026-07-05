<?php

namespace App\Http\Resources\Mobile\Concerns;

use App\Support\Money;

/**
 * Every monetary value in the mobile API is emitted as an object carrying
 * both the canonical integer `paise` (the only value clients should do math
 * on) and a display-ready `formatted` string. Keeps the wire format
 * consistent with the storefront's Money value object.
 */
trait FormatsMoney
{
    /**
     * @return array{paise: int, formatted: string}|null
     */
    protected function money(?Money $money): ?array
    {
        if ($money === null) {
            return null;
        }

        return [
            'paise' => $money->paise(),
            'formatted' => $money->format(),
        ];
    }
}
