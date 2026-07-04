<?php

namespace App\Domain\Payments\Drivers;

use App\Domain\Payments\Contracts\PaymentGatewayDriver;
use App\Models\PaymentGateway;

/**
 * Base for gateways whose checkout flow bounces the customer through a
 * hosted redirect page (cards/UPI/netbanking). initiate() must populate
 * GatewayInitiationResult::$redirectUrl. The return leg is NEVER trusted to
 * mark a payment paid — ProcessPaymentCallbackJob always re-verifies
 * server-to-server for direction=redirect callbacks, regardless of what
 * parseWebhook() would have said.
 */
abstract class RedirectGatewayDriver implements PaymentGatewayDriver
{
    public function __construct(protected readonly PaymentGateway $gateway) {}
}
