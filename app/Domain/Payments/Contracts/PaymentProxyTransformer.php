<?php

namespace App\Domain\Payments\Contracts;

interface PaymentProxyTransformer
{
    /**
     * Normalizes a proxy partner's payload shape into the underlying
     * gateway's native webhook payload shape.
     *
     * @param  array<string, mixed>  $decodedPayload
     * @return array<string, mixed>
     */
    public function transform(array $decodedPayload): array;
}
