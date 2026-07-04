<?php

namespace App\Domain\Payments\Proxy;

use App\Models\PaymentProxy;

class PaymentProxyVerifier
{
    public function verify(PaymentProxy $proxy, string $body, array $headers): bool
    {
        $headerName = strtolower($proxy->hmac_header ?? '');
        $values = $headers[$headerName] ?? [];
        $provided = is_array($values) ? ($values[0] ?? '') : (string) $values;

        if ($provided === '') {
            return false;
        }

        $expected = hash_hmac($proxy->hmac_algo, $body, $proxy->shared_secret);

        return hash_equals($expected, $provided);
    }
}
