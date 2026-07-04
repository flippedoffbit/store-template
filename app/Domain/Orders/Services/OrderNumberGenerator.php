<?php

namespace App\Domain\Orders\Services;

use App\Models\Order;
use Illuminate\Support\Str;

class OrderNumberGenerator
{
    private const MAX_ATTEMPTS = 5;

    public function generate(): string
    {
        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            $number = 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));

            if (! Order::query()->where('number', $number)->exists()) {
                return $number;
            }
        }

        throw new \RuntimeException('Could not generate a unique order number.');
    }
}
