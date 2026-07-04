<?php

use App\Enums\PaymentState;
use App\Models\NotificationLog;
use App\Models\Payment;
use App\Models\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a stuck delayed payment resolves to paid on reconciliation', function () {
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $payment = Payment::factory()->create([
        'payment_gateway_id' => $gateway->id,
        'state' => 'processing',
        'meta' => ['fake_scenario' => 'delayed'],
        'verify_attempts' => 1, // FakeGateway resolves "delayed" to Paid once verify_attempts >= 1
        'last_verified_at' => now()->subMinutes(30),
    ]);

    $this->artisan('payments:reconcile')->assertSuccessful();

    expect($payment->fresh()->state)->toBe(PaymentState::Paid);
});

test('a payment that never resolves escalates to manual_review after enough attempts', function () {
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $payment = Payment::factory()->create([
        'payment_gateway_id' => $gateway->id,
        'state' => 'processing',
        'meta' => ['fake_scenario' => 'never_arrives'],
        'verify_attempts' => 4,
        'last_verified_at' => now()->subMinutes(30),
    ]);

    $this->artisan('payments:reconcile')->assertSuccessful();

    $fresh = $payment->fresh();

    expect($fresh->state)->toBe(PaymentState::ManualReview)
        ->and($fresh->verify_attempts)->toBe(5);

    expect(NotificationLog::where('notifiable_id', $payment->id)->where('notifiable_type', Payment::class)->where('type', 'admin_manual_review')->exists())->toBeTrue();
});

test('a recently-verified payment is left alone', function () {
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $payment = Payment::factory()->create([
        'payment_gateway_id' => $gateway->id,
        'state' => 'processing',
        'meta' => ['fake_scenario' => 'never_arrives'],
        'last_verified_at' => now()->subMinutes(2),
    ]);

    $this->artisan('payments:reconcile')->assertSuccessful();

    $fresh = $payment->fresh();

    expect($fresh->verify_attempts)->toBe(0)
        ->and($fresh->state)->toBe(PaymentState::Processing);
});
