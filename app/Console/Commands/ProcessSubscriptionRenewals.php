<?php

namespace App\Console\Commands;

use App\Domain\Subscriptions\Exceptions\IllegalSubscriptionTransitionException;
use App\Domain\Subscriptions\Services\SubscriptionRenewalService;
use App\Domain\Subscriptions\StateMachine\SubscriptionStateMachine;
use App\Enums\SubscriptionRenewalStatus;
use App\Enums\SubscriptionStatus;
use App\Models\SubscriptionRenewal;
use Illuminate\Console\Command;
use Laravel\Pennant\Feature;
use Throwable;

class ProcessSubscriptionRenewals extends Command
{
    protected $signature = 'subscriptions:process-renewals';

    protected $description = 'Charge due subscription renewals and finalize at-period-end cancellations.';

    public function handle(SubscriptionRenewalService $renewalService, SubscriptionStateMachine $stateMachine): int
    {
        if (! Feature::active('subscriptions')) {
            $this->info('Subscriptions feature is disabled — nothing to do.');

            return self::SUCCESS;
        }

        $processed = 0;
        $finalized = 0;

        SubscriptionRenewal::query()
            ->whereIn('status', [SubscriptionRenewalStatus::Scheduled, SubscriptionRenewalStatus::Retrying])
            ->where('scheduled_for', '<=', now())
            ->cursor()
            ->each(function (SubscriptionRenewal $renewal) use ($renewalService, $stateMachine, &$processed, &$finalized) {
                $subscription = $renewal->subscription;

                if ($subscription->cancel_at_period_end) {
                    try {
                        $stateMachine->transition($subscription, SubscriptionStatus::Cancelled);
                    } catch (IllegalSubscriptionTransitionException) {
                        // Already resolved by another path — leave it alone.
                    }
                    $renewal->delete();
                    $finalized++;

                    return;
                }

                try {
                    $renewalService->executeRenewal($renewal);
                    $processed++;
                } catch (Throwable $e) {
                    $this->error("Renewal #{$renewal->id} failed: {$e->getMessage()}");
                }
            });

        $this->info("Processed {$processed} renewal(s), finalized {$finalized} cancellation(s).");

        return self::SUCCESS;
    }
}
