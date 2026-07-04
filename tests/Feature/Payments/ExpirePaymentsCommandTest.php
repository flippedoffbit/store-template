<?php

use App\Enums\PaymentState;
use App\Models\Payment;
use App\Models\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('expires payments past their TTL and leaves everything else untouched', function () {
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);

    $expired = Payment::factory()->create(['payment_gateway_id' => $gateway->id, 'state' => 'initiated', 'expires_at' => now()->subMinute()]);
    $notYet = Payment::factory()->create(['payment_gateway_id' => $gateway->id, 'state' => 'initiated', 'expires_at' => now()->addMinute()]);
    $noExpiry = Payment::factory()->create(['payment_gateway_id' => $gateway->id, 'state' => 'initiated', 'expires_at' => null]);
    $alreadyPaid = Payment::factory()->create(['payment_gateway_id' => $gateway->id, 'state' => 'paid', 'expires_at' => now()->subMinute()]);

    $this->artisan('payments:expire')->assertSuccessful();

    expect($expired->fresh()->state)->toBe(PaymentState::Expired)
        ->and($notYet->fresh()->state)->toBe(PaymentState::Initiated)
        ->and($noExpiry->fresh()->state)->toBe(PaymentState::Initiated)
        ->and($alreadyPaid->fresh()->state)->toBe(PaymentState::Paid);
});
