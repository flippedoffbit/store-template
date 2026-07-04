<?php

use App\Domain\Payments\Services\PaymentTokenVault;
use App\Models\PaymentGateway;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('storing a new default token unsets the previous default', function () {
    $user = User::factory()->create();
    $gateway = PaymentGateway::factory()->create();
    $vault = app(PaymentTokenVault::class);

    $first = $vault->store($user, $gateway, ['gateway_token' => 'tok_1', 'type' => 'card', 'is_default' => true]);
    $second = $vault->store($user, $gateway, ['gateway_token' => 'tok_2', 'type' => 'card', 'is_default' => true]);

    expect($first->fresh()->is_default)->toBeFalse()
        ->and($second->fresh()->is_default)->toBeTrue();
});

test('forUser scopes tokens to the user and gateway', function () {
    $user = User::factory()->create();
    $gatewayA = PaymentGateway::factory()->create(['code' => 'gw-a']);
    $gatewayB = PaymentGateway::factory()->create(['code' => 'gw-b']);
    $vault = app(PaymentTokenVault::class);

    $vault->store($user, $gatewayA, ['gateway_token' => 'tok_1', 'type' => 'card']);
    $vault->store($user, $gatewayB, ['gateway_token' => 'tok_2', 'type' => 'card']);

    expect($vault->forUser($user, $gatewayA))->toHaveCount(1);
});

test('setDefault flips the default flag and clears any previous default', function () {
    $user = User::factory()->create();
    $gateway = PaymentGateway::factory()->create();
    $vault = app(PaymentTokenVault::class);

    $first = $vault->store($user, $gateway, ['gateway_token' => 'tok_1', 'type' => 'card', 'is_default' => true]);
    $second = $vault->store($user, $gateway, ['gateway_token' => 'tok_2', 'type' => 'card']);

    $vault->setDefault($second);

    expect($first->fresh()->is_default)->toBeFalse()
        ->and($second->fresh()->is_default)->toBeTrue();
});
