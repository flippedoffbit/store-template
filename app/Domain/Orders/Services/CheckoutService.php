<?php

namespace App\Domain\Orders\Services;

use App\Domain\Payments\Services\PaymentInitiationService;
use App\Domain\Payments\StateMachine\PaymentStateMachine;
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

        $order->update(['status' => OrderStatus::AwaitingPayment]);

        $payment = $this->paymentInitiationService->initiate($order, $gateway, $order->grand_total_paise, $token);

        // The customer is now at the gateway completing payment (or, for
        // non-automated gateways, the order awaits manual confirmation) —
        // "processing" is the only state a webhook/manual review can resolve
        // out of into paid/failed.
        $this->paymentStateMachine->transition($payment, PaymentState::Processing, ActorType::System, null, 'awaiting_confirmation');

        return $order->fresh(['items', 'addresses', 'payments']);
    }
}
