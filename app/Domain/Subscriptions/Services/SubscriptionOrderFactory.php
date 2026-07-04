<?php

namespace App\Domain\Subscriptions\Services;

use App\Domain\Inventory\Services\StockReservationService;
use App\Domain\Orders\Services\OrderNumberGenerator;
use App\Enums\OrderCreatedVia;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Subscription;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Builds subscription-cycle orders directly from SubscriptionItem rows — no
 * Cart/CartPricingService involved. Recurring GST/shipping calculation is out
 * of scope for this phase; line items carry zero tax. Orders come back
 * editable so the caller (SubscriptionRenewalService) can still attach a
 * signup/proration fee before locking them ahead of payment.
 */
class SubscriptionOrderFactory
{
    public function __construct(
        private readonly OrderNumberGenerator $numberGenerator,
        private readonly StockReservationService $reservationService,
    ) {}

    public function createOrderForCycle(Subscription $subscription): Order
    {
        $subscription->loadMissing('items.productVariant.product', 'user');

        return DB::transaction(function () use ($subscription) {
            $order = $this->createShellOrder($subscription, Money::zero());

            $subtotal = Money::zero();

            foreach ($subscription->items as $item) {
                $variant = $item->productVariant;
                $product = $variant->product;
                $lineTotal = $item->unit_price_paise->multiply($item->quantity);
                $subtotal = $subtotal->add($lineTotal);

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_variant_id' => $variant->id,
                    'name' => $product->name,
                    'variant_name' => $variant->name,
                    'sku' => $variant->sku,
                    'unit_price_paise' => $item->unit_price_paise,
                    'quantity' => $item->quantity,
                    'line_subtotal_paise' => $lineTotal,
                    'discount_paise' => Money::zero(),
                    'tax_rate_bps' => 0,
                    'tax_paise' => Money::zero(),
                    'cgst_paise' => Money::zero(),
                    'sgst_paise' => Money::zero(),
                    'igst_paise' => Money::zero(),
                    'line_total_paise' => $lineTotal,
                ]);
            }

            $order->items_subtotal_paise = $subtotal;
            $order->grand_total_paise = $subtotal;
            $order->save();

            $this->reservationService->reserve($order);

            return $order->fresh(['items']);
        });
    }

    public function createProrationOrder(Subscription $subscription): Order
    {
        $subscription->loadMissing('user');

        return $this->createShellOrder($subscription, Money::zero());
    }

    private function createShellOrder(Subscription $subscription, Money $subtotal): Order
    {
        return Order::create([
            'number' => $this->numberGenerator->generate(),
            'user_id' => $subscription->user_id,
            'email' => $subscription->user->email,
            'status' => OrderStatus::Pending,
            'currency' => 'INR',
            'items_subtotal_paise' => $subtotal,
            'discount_total_paise' => Money::zero(),
            'shipping_total_paise' => Money::zero(),
            'tax_total_paise' => Money::zero(),
            'fee_total_paise' => Money::zero(),
            'grand_total_paise' => $subtotal,
            'paid_total_paise' => Money::zero(),
            'refunded_total_paise' => Money::zero(),
            'created_via' => OrderCreatedVia::Subscription,
            'is_editable' => true,
            'parent_order_id' => $subscription->initial_order_id,
            'placed_at' => now(),
        ]);
    }
}
