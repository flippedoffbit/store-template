<?php

use App\Domain\Payments\Drivers\CodGatewayDriver;
use App\Domain\Payments\Drivers\FakeGatewayDriver;
use App\Domain\Payments\Drivers\ManualGatewayDriver;
use App\Domain\Payments\Drivers\PaymentGatewayRegistry;
use App\Domain\Payments\Drivers\RazorpayGatewayDriver;
use App\Models\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('resolves the correct driver class for each known driver key', function (string $driverKey, string $expectedClass) {
    $gateway = PaymentGateway::factory()->make(['driver' => $driverKey]);

    expect((new PaymentGatewayRegistry)->driverFor($gateway))->toBeInstanceOf($expectedClass);
})->with([
    ['razorpay', RazorpayGatewayDriver::class],
    ['manual', ManualGatewayDriver::class],
    ['cod', CodGatewayDriver::class],
    ['fake', FakeGatewayDriver::class],
]);

test('an unknown driver key throws', function () {
    $gateway = PaymentGateway::factory()->make(['driver' => 'nonexistent']);

    expect(fn () => (new PaymentGatewayRegistry)->driverFor($gateway))->toThrow(InvalidArgumentException::class);
});
