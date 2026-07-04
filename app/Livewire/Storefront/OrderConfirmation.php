<?php

namespace App\Livewire\Storefront;

use App\Models\Order;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Route: /orders/{order:ulid}/confirmation. No extra ownership check is
 * applied — the ulid is an unguessable public identifier by design (see
 * BUILD_PLAN.md's "Public IDs: ULID" decision), so holding the link is
 * treated as sufficient to view the confirmation, exactly as guest
 * checkouts (with no user_id at all) require.
 */
#[Layout('theme::layouts.app')]
class OrderConfirmation extends Component
{
    public Order $order;

    public function mount(Order $order): void
    {
        $this->order = $order->load(['items', 'payments', 'addresses']);
    }

    public function statusMessage(): string
    {
        $state = $this->order->payments->last()?->state?->value;

        return match ($state) {
            'processing', 'verifying' => "We're confirming your payment. This usually only takes a moment.",
            'paid' => 'Payment received. Thank you for your order!',
            'failed' => 'Your payment did not go through. Please contact us or try again.',
            'manual_review' => 'Your payment is under manual review. We will update you shortly.',
            'expired' => 'Your payment attempt expired. Please contact us to complete your order.',
            default => 'Your order has been placed.',
        };
    }

    public function render()
    {
        return view('theme::pages.order-confirmation');
    }
}
