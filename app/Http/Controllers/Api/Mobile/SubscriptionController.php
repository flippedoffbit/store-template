<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Domain\Subscriptions\Exceptions\IllegalSubscriptionTransitionException;
use App\Domain\Subscriptions\Exceptions\SubscriptionsDisabledException;
use App\Domain\Subscriptions\Services\SubscriptionManagementService;
use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\SubscriptionResource;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Manage the authenticated user's subscriptions: list, view, pause, resume and
 * cancel. Lifecycle mutations delegate to SubscriptionManagementService, which
 * enforces legal state transitions. Signup is intentionally absent — it needs a
 * vaulted PaymentToken flow that lives outside this API. Ownership is checked on
 * every action.
 */
class SubscriptionController extends Controller
{
    public function __construct(private readonly SubscriptionManagementService $subscriptions) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $subscriptions = Subscription::query()
            ->where('user_id', $request->user()->id)
            ->with(['plan', 'items.productVariant'])
            ->latest('id')
            ->paginate(20);

        return SubscriptionResource::collection($subscriptions);
    }

    public function show(Request $request, Subscription $subscription): SubscriptionResource
    {
        $this->authorizeOwnership($request, $subscription);

        $subscription->load(['plan', 'items.productVariant']);

        return new SubscriptionResource($subscription);
    }

    public function pause(Request $request, Subscription $subscription): SubscriptionResource
    {
        $this->authorizeOwnership($request, $subscription);

        try {
            $subscription = $this->subscriptions->pause($subscription);
        } catch (SubscriptionsDisabledException|IllegalSubscriptionTransitionException $e) {
            abort(422, $e->getMessage());
        }

        return $this->present($subscription);
    }

    public function resume(Request $request, Subscription $subscription): SubscriptionResource
    {
        $this->authorizeOwnership($request, $subscription);

        try {
            $subscription = $this->subscriptions->resume($subscription);
        } catch (SubscriptionsDisabledException|IllegalSubscriptionTransitionException $e) {
            abort(422, $e->getMessage());
        }

        return $this->present($subscription);
    }

    public function cancel(Request $request, Subscription $subscription): SubscriptionResource
    {
        $this->authorizeOwnership($request, $subscription);

        $validated = $request->validate([
            'at_period_end' => ['sometimes', 'boolean'],
        ]);

        $atPeriodEnd = $validated['at_period_end'] ?? true;

        try {
            $subscription = $this->subscriptions->cancel($subscription, $atPeriodEnd);
        } catch (SubscriptionsDisabledException|IllegalSubscriptionTransitionException $e) {
            abort(422, $e->getMessage());
        }

        return $this->present($subscription);
    }

    private function authorizeOwnership(Request $request, Subscription $subscription): void
    {
        abort_unless($subscription->user_id === $request->user()->id, 403);
    }

    private function present(Subscription $subscription): SubscriptionResource
    {
        return new SubscriptionResource($subscription->load(['plan', 'items.productVariant']));
    }
}
