<?php

namespace App\Domain\Payments\Proxy;

use App\Domain\Payments\Contracts\PaymentProxyTransformer;

/**
 * For a proxy partner that already relays the gateway's native payload
 * shape unchanged.
 */
class IdentityProxyTransformer implements PaymentProxyTransformer
{
    public function transform(array $decodedPayload): array
    {
        return $decodedPayload;
    }
}
