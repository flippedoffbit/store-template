<?php

namespace App\Domain\Payments\Gateways;

final class GatewayInitiationResult
{
    public function __construct(
        public readonly ?string $gatewayPaymentId = null,
        public readonly ?string $gatewayOrderId = null,
        public readonly ?string $redirectUrl = null,
        public readonly array $meta = [],
    ) {}
}
