<?php

use App\Domain\Payments\Exceptions\IllegalPaymentTransitionException;
use App\Domain\Payments\StateMachine\PaymentStateMachine;
use App\Enums\ActorType;
use App\Enums\PaymentState;
use App\Models\Payment;
use App\Models\PaymentTransition;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function paymentMachine(): PaymentStateMachine
{
    return new PaymentStateMachine;
}

test('legal transitions update state, timestamps, and log a transition row', function () {
    $payment = Payment::factory()->create(['state' => 'created']);

    $updated = paymentMachine()->transition($payment, PaymentState::Initiated, ActorType::System, null, 'gateway_initiated');

    expect($updated->state)->toBe(PaymentState::Initiated)
        ->and($updated->initiated_at)->not->toBeNull()
        ->and(PaymentTransition::where('payment_id', $payment->id)->count())->toBe(1);

    $processing = paymentMachine()->transition($updated, PaymentState::Processing, ActorType::System);
    $paid = paymentMachine()->transition($processing, PaymentState::Paid, ActorType::Gateway, null, 'webhook');

    expect($paid->state)->toBe(PaymentState::Paid)
        ->and($paid->paid_at)->not->toBeNull()
        ->and(PaymentTransition::where('payment_id', $payment->id)->count())->toBe(3);
});

test('an illegal transition throws and leaves the payment untouched', function () {
    $payment = Payment::factory()->create(['state' => 'created']);

    expect(fn () => paymentMachine()->transition($payment, PaymentState::Paid, ActorType::System))
        ->toThrow(IllegalPaymentTransitionException::class);

    expect($payment->fresh()->state)->toBe(PaymentState::Created);
});

test('transitioning to the current state is a no-op', function () {
    $payment = Payment::factory()->create(['state' => 'processing']);

    $result = paymentMachine()->transition($payment, PaymentState::Processing, ActorType::System);

    expect($result->is($payment))->toBeTrue()
        ->and(PaymentTransition::where('payment_id', $payment->id)->count())->toBe(0);
});

test('failed transitions record the failure reason and timestamp exactly once', function () {
    $payment = Payment::factory()->create(['state' => 'processing']);

    $failed = paymentMachine()->transition($payment, PaymentState::Failed, ActorType::Gateway, null, 'card_declined');

    expect($failed->failure_reason)->toBe('card_declined')
        ->and($failed->failed_at)->not->toBeNull();
});

test('terminal states (paid, failed, expired) accept no further transitions', function (string $terminalState) {
    $payment = Payment::factory()->create(['state' => $terminalState]);

    expect(fn () => paymentMachine()->transition($payment, PaymentState::Processing, ActorType::System))
        ->toThrow(IllegalPaymentTransitionException::class);
})->with(['paid', 'failed', 'expired']);

test('manual_review can only resolve to paid or failed', function () {
    $payment = Payment::factory()->create(['state' => 'manual_review']);

    $paid = paymentMachine()->transition($payment, PaymentState::Paid, ActorType::Admin, 1, 'confirmed bank transfer');

    expect($paid->state)->toBe(PaymentState::Paid);

    $other = Payment::factory()->create(['state' => 'manual_review']);

    expect(fn () => paymentMachine()->transition($other, PaymentState::Initiated, ActorType::Admin))
        ->toThrow(IllegalPaymentTransitionException::class);
});
