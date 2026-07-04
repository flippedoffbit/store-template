<?php

namespace App\Domain\Payments\StateMachine;

use App\Domain\Payments\Exceptions\IllegalRefundTransitionException;
use App\Enums\ActorType;
use App\Enums\RefundState;
use App\Models\Refund;
use App\Models\RefundTransition;
use Illuminate\Support\Facades\DB;

/**
 * The only place refunds.state is allowed to change. Mirrors
 * PaymentStateMachine's shape, logging every transition to
 * refund_transitions and refusing illegal ones outright.
 */
class RefundStateMachine
{
    private const TRANSITIONS = [
        'requested' => ['processing', 'failed', 'cancelled'],
        'processing' => ['completed', 'failed'],
        'completed' => [],
        'failed' => [],
        'cancelled' => [],
    ];

    public function transition(
        Refund $refund,
        RefundState $to,
        ActorType $actorType,
        ?int $actorId = null,
        ?string $reason = null,
        array $context = []
    ): Refund {
        if ($refund->state === $to) {
            return $refund;
        }

        if (! in_array($to->value, self::TRANSITIONS[$refund->state->value], true)) {
            throw IllegalRefundTransitionException::from($refund, $to);
        }

        return DB::transaction(function () use ($refund, $to, $actorType, $actorId, $reason, $context) {
            RefundTransition::create([
                'refund_id' => $refund->id,
                'from_state' => $refund->state,
                'to_state' => $to,
                'actor_type' => $actorType,
                'actor_id' => $actorId,
                'reason' => $reason,
                'context' => $context,
                'created_at' => now(),
            ]);

            $refund->state = $to;
            $this->applyTimestamps($refund, $to, $reason);
            $refund->save();

            return $refund->fresh();
        });
    }

    private function applyTimestamps(Refund $refund, RefundState $to, ?string $reason): void
    {
        if ($to === RefundState::Completed) {
            $refund->processed_at ??= now();
        } elseif ($to === RefundState::Failed) {
            $refund->processed_at ??= now();
            $refund->failure_reason ??= $reason;
        }
    }
}
