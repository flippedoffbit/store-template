<?php

use App\Domain\Payments\Services\ManualReviewService;
use App\Enums\ActorType;
use App\Enums\PaymentState;
use App\Models\Payment;
use App\Models\PaymentTransition;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('markPaid transitions a manual_review payment to paid with the reason logged', function () {
    $payment = Payment::factory()->create(['state' => 'manual_review']);

    $result = app(ManualReviewService::class)->markPaid($payment, 1, 'confirmed bank transfer receipt');

    expect($result->state)->toBe(PaymentState::Paid);

    $transition = PaymentTransition::where('payment_id', $payment->id)->latest('id')->first();

    expect($transition->reason)->toBe('confirmed bank transfer receipt')
        ->and($transition->actor_type)->toBe(ActorType::Admin)
        ->and($transition->actor_id)->toBe(1);
});

test('markFailed transitions out of processing with a mandatory reason', function () {
    $payment = Payment::factory()->create(['state' => 'processing']);

    $result = app(ManualReviewService::class)->markFailed($payment, 2, 'customer disputed via support ticket');

    expect($result->state)->toBe(PaymentState::Failed);
});

test('an empty reason is rejected', function () {
    $payment = Payment::factory()->create(['state' => 'manual_review']);

    expect(fn () => app(ManualReviewService::class)->markFailed($payment, 1, '   '))
        ->toThrow(InvalidArgumentException::class);
});
