<?php

namespace App\Domain\Orders\Services;

use App\Domain\Payments\Services\PaymentInitiationService;
use App\Domain\Payments\StateMachine\PaymentStateMachine;
use App\Domain\Wallet\Services\WalletRedemptionService;
use App\Enums\ActorType;
use App\Enums\OrderCreatedVia;
use App\Enums\OrderStatus;
use App\Enums\PaymentState;
use App\Models\Cart;
use App\Models\DeliverySlot;
use App\Models\Order;
use App\Models\PaymentGateway;
use App\Models\PaymentToken;
use App\Models\PickupLocation;

/**
 * Turns a priced cart into an order and its first payment attempt in one
 * flow. Payment resolution (paid/failed) always happens later, out of band —
 * see OrderFulfillmentService — never synchronously here.
 */
class CheckoutService
{
    public function __construct(
        private readonly OrderCreationService $orderCreationService,
        private readonly PaymentInitiationService $paymentInitiationService,
        private readonly PaymentStateMachine $paymentStateMachine,
        private readonly WalletRedemptionService $walletRedemption,
        private readonly OrderFulfillmentService $fulfillmentService,
    ) {}

    public function checkout(
        Cart $cart,
        string $email,
        array $billingAddress,
        ?array $shippingAddress,
        PaymentGateway $gateway,
        ?PaymentToken $token = null,
        OrderCreatedVia $createdVia = OrderCreatedVia::Storefront,
        ?string $phone = null,
        ?string $customerNote = null,
        array $meta = [],
        ?PickupLocation $pickupLocation = null,
        ?DeliverySlot $deliverySlot = null,
        bool $useStoreCredit = false,
    ): Order {
        $order = $this->orderCreationService->createFromCart(
            cart: $cart,
            email: $email,
            billingAddress: $billingAddress,
            shippingAddress: $shippingAddress,
            createdVia: $createdVia,
            phone: $phone,
            customerNote: $customerNote,
            meta: $meta,
            pickupLocation: $pickupLocation,
            deliverySlot: $deliverySlot,
        );

        // Redeem the shopper's store credit against the order before charging a
        // card, so the gateway only ever sees the remaining balance.
        $payable = $order->grand_total_paise;

        if ($useStoreCredit && $cart->user !== null) {
            $payable = $this->walletRedemption->applyToOrder($order->fresh(), $cart->user);
        }

        // Store credit covered the whole order — settle it outright, no gateway.
        if (! $payable->isPositive()) {
            $this->fulfillmentService->settlePaidByStoreCredit($order->fresh());

            return $order->fresh(['items', 'addresses', 'payments']);
        }

        $order->update(['status' => OrderStatus::AwaitingPayment]);

        $payment = $this->paymentInitiationService->initiate($order->fresh(), $gateway, $payable, $token);

        // The customer is now at the gateway completing payment (or, for
        // non-automated gateways, the order awaits manual confirmation) —
        // "processing" is the only state a webhook/manual review can resolve
        // out of into paid/failed.
        $this->paymentStateMachine->transition($payment, PaymentState::Processing, ActorType::System, null, 'awaiting_confirmation');

        return $order->fresh(['items', 'addresses', 'payments']);
    }
}
