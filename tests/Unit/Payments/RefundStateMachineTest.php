<?php

use App\Domain\Payments\Exceptions\IllegalRefundTransitionException;
use App\Domain\Payments\StateMachine\RefundStateMachine;
use App\Enums\ActorType;
use App\Enums\RefundState;
use App\Models\Refund;
use App\Models\RefundTransition;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function refundMachine(): RefundStateMachine
{
    return new RefundStateMachine;
}

test('legal transitions update state, timestamps, and log a transition row', function () {
    $refund = Refund::factory()->create(['state' => 'requested']);

    $processing = refundMachine()->transition($refund, RefundState::Processing, ActorType::System, null, 'gateway_refund_initiated');
    expect($processing->state)->toBe(RefundState::Processing);

    $completed = refundMachine()->transition($processing, RefundState::Completed, ActorType::System);

    expect($completed->state)->toBe(RefundState::Completed)
        ->and($completed->processed_at)->not->toBeNull()
        ->and(RefundTransition::where('refund_id', $refund->id)->count())->toBe(2);
});

test('requested cannot jump straight to completed', function () {
    $refund = Refund::factory()->create(['state' => 'requested']);

    expect(fn () => refundMachine()->transition($refund, RefundState::Completed, ActorType::System))
        ->toThrow(IllegalRefundTransitionException::class);
});

test('requested can be cancelled directly', function () {
    $refund = Refund::factory()->create(['state' => 'requested']);

    $cancelled = refundMachine()->transition($refund, RefundState::Cancelled, ActorType::User, null, 'customer_cancelled');

    expect($cancelled->state)->toBe(RefundState::Cancelled);
});

test('terminal states accept no further transitions', function (string $terminalState) {
    $refund = Refund::factory()->create(['state' => $terminalState]);

    expect(fn () => refundMachine()->transition($refund, RefundState::Processing, ActorType::System))
        ->toThrow(IllegalRefundTransitionException::class);
})->with(['completed', 'failed', 'cancelled']);

test('transitioning to the current state is a no-op', function () {
    $refund = Refund::factory()->create(['state' => 'processing']);

    $result = refundMachine()->transition($refund, RefundState::Processing, ActorType::System);

    expect($result->is($refund))->toBeTrue()
        ->and(RefundTransition::where('refund_id', $refund->id)->count())->toBe(0);
});
