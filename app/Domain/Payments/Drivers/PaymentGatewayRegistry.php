<?php

namespace App\Domain\Payments\Drivers;

use App\Domain\Payments\Contracts\PaymentGatewayDriver;
use App\Models\PaymentGateway;
use InvalidArgumentException;

class PaymentGatewayRegistry
{
    private const DRIVER_MAP = [
        'razorpay' => RazorpayGatewayDriver::class,
        'manual' => ManualGatewayDriver::class,
        'cod' => CodGatewayDriver::class,
        'fake' => FakeGatewayDriver::class,
    ];

    public function driverFor(PaymentGateway $gateway): PaymentGatewayDriver
    {
        $class = self::DRIVER_MAP[$gateway->driver] ?? null;

        if ($class === null) {
            throw new InvalidArgumentException("No payment gateway driver registered for \"{$gateway->driver}\".");
        }

        return new $class($gateway);
    }
}
