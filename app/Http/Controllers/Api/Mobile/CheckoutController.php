<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Orders\Exceptions\DeliverySlotFullException;
use App\Domain\Orders\Services\CheckoutService;
use App\Domain\Pricing\Shipping\ShippingZoneResolver;
use App\Enums\OrderCreatedVia;
use App\Http\Resources\Mobile\CheckoutResultResource;
use App\Http\Resources\Mobile\OrderResource;
use App\Http\Resources\Mobile\PaymentGatewayResource;
use App\Models\DeliverySlot;
use App\Models\Order;
use App\Models\PaymentGateway;
use App\Models\PickupLocation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Stateless mirror of the storefront Checkout / OrderConfirmation Livewire
 * components. The terminal `store()` action reuses CheckoutService EXACTLY
 * (same signature, same rate-limit contract) — no pricing/checkout/stock logic
 * lives here. Guest checkout is supported: auth is optional and the cart is
 * resolved via the X-Cart-Token header when unauthenticated.
 */
class CheckoutController extends MobileController
{
    /**
     * The enabled payment methods, ordered as the storefront lists them.
     * Credentials are never exposed (see PaymentGatewayResource).
     */
    public function paymentGateways(): AnonymousResourceCollection
    {
        $gateways = PaymentGateway::query()
            ->where('is_enabled', true)
            ->orderBy('sort_order')
            ->get();

        return PaymentGatewayResource::collection($gateways);
    }

    /**
     * Delivery zone + slots + pickup locations for a pincode. Powers the
     * shipping-method step; safe for guests to browse.
     */
    public function shippingOptions(Request $request, ShippingZoneResolver $zoneResolver): JsonResponse
    {
        $data = $request->validate([
            'pincode' => ['required', 'string', 'max:12'],
        ]);

        $zone = $zoneResolver->resolveByPincode($data['pincode']);

        $slots = [];
        if ($zone !== null) {
            $slots = DeliverySlot::query()
                ->where('shipping_zone_id', $zone->id)
                ->whereDate('date', '>=', now()->toDateString())
                ->orderBy('date')
                ->orderBy('start_time')
                ->get()
                ->map(fn (DeliverySlot $slot) => [
                    'id' => $slot->id,
                    'date' => $slot->date?->toDateString(),
                    'start_time' => $slot->start_time,
                    'end_time' => $slot->end_time,
                    'remaining' => max(0, $slot->capacity - $slot->booked_count),
                    'surcharge' => [
                        'paise' => $slot->surcharge_paise->paise(),
                        'formatted' => $slot->surcharge_paise->format(),
                    ],
                ])
                ->values();
        }

        $pickupLocations = PickupLocation::query()
            ->where('is_active', true)
            ->get()
            ->map(fn (PickupLocation $location) => [
                'id' => $location->id,
                'name' => $location->name,
                'address' => $location->address,
                'pincode' => $location->pincode,
                'hours' => $location->hours,
            ])
            ->values();

        return response()->json([
            'zone' => $zone !== null ? [
                'id' => $zone->id,
                'name' => $zone->name,
                'strategy' => $zone->strategy->value,
                'free_shipping_threshold' => $zone->free_shipping_threshold_paise !== null ? [
                    'paise' => $zone->free_shipping_threshold_paise->paise(),
                    'formatted' => $zone->free_shipping_threshold_paise->format(),
                ] : null,
            ] : null,
            'delivery_slots' => $slots,
            'pickup_locations' => $pickupLocations,
        ]);
    }

    /**
     * Place the order. Terminal action — mirrors Checkout::placeOrder exactly,
     * including its per-user/IP rate limit, and reuses CheckoutService verbatim.
     */
    public function store(Request $request, CheckoutService $checkoutService): JsonResponse
    {
        // Rate limit — same key/window/threshold as the web component.
        $rateLimitKey = 'checkout-place-order:'.($request->user()?->id ?? $request->ip());

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            return response()->json([
                'message' => 'Too many attempts. Please wait '.RateLimiter::availableIn($rateLimitKey).' seconds and try again.',
            ], 429);
        }

        RateLimiter::hit($rateLimitKey, 60);

        $cart = $this->resolveCart($request);
        $cart->loadMissing('items');

        if ($cart->items->isEmpty()) {
            throw ValidationException::withMessages([
                'cart' => ['Your cart is empty.'],
            ]);
        }

        $shipToBilling = $request->boolean('ship_to_billing', true);

        $rules = [
            'email' => [$request->user() !== null ? 'nullable' : 'required', 'email'],
            'phone' => ['nullable', 'string', 'max:32'],
            'billing.name' => ['required', 'string', 'max:255'],
            'billing.line1' => ['required', 'string', 'max:255'],
            'billing.line2' => ['nullable', 'string', 'max:255'],
            'billing.city' => ['required', 'string', 'max:255'],
            'billing.state' => ['required', 'string', 'max:255'],
            'billing.state_code' => ['nullable', 'string', 'max:10'],
            'billing.pincode' => ['required', 'string', 'max:12'],
            'billing.gstin' => ['nullable', 'string', 'max:32'],
            'billing.phone' => ['nullable', 'string', 'max:32'],
            'ship_to_billing' => ['boolean'],
            'payment_gateway_id' => ['required', 'exists:payment_gateways,id'],
            'coupon_code' => ['nullable', 'string'],
            'customer_note' => ['nullable', 'string'],
            'use_store_credit' => ['boolean'],
            'pickup_location_id' => ['nullable', 'exists:pickup_locations,id'],
            'delivery_slot_id' => ['nullable', 'exists:delivery_slots,id'],
        ];

        if (! $shipToBilling) {
            $rules = [...$rules,
                'shipping.name' => ['required', 'string', 'max:255'],
                'shipping.line1' => ['required', 'string', 'max:255'],
                'shipping.line2' => ['nullable', 'string', 'max:255'],
                'shipping.city' => ['required', 'string', 'max:255'],
                'shipping.state' => ['required', 'string', 'max:255'],
                'shipping.state_code' => ['nullable', 'string', 'max:10'],
                'shipping.pincode' => ['required', 'string', 'max:12'],
                'shipping.phone' => ['nullable', 'string', 'max:32'],
            ];
        }

        $validated = $request->validate($rules);

        $email = $validated['email'] ?? $request->user()?->email;
        $phone = $this->nullableString($validated['phone'] ?? null);
        $useStoreCredit = $request->boolean('use_store_credit', true);

        $gateway = PaymentGateway::findOrFail($validated['payment_gateway_id']);

        $pickupLocation = isset($validated['pickup_location_id'])
            ? PickupLocation::find($validated['pickup_location_id'])
            : null;
        $deliverySlot = isset($validated['delivery_slot_id'])
            ? DeliverySlot::find($validated['delivery_slot_id'])
            : null;

        $billingAddress = $this->billingAddress($validated['billing'], $phone);

        // Web parity: shipToBilling passes billing as the shipping address (the
        // service copies it into the order). When picking up locally, no
        // shipping address is needed and null is passed.
        $shippingAddress = $pickupLocation !== null
            ? null
            : ($shipToBilling
                ? $billingAddress
                : $this->shippingAddress($validated['shipping'], $phone));

        $customerNote = $this->nullableString($validated['customer_note'] ?? null);

        try {
            $order = $checkoutService->checkout(
                cart: $cart,
                email: $email,
                billingAddress: $billingAddress,
                shippingAddress: $shippingAddress,
                gateway: $gateway,
                createdVia: OrderCreatedVia::Api,
                phone: $phone,
                customerNote: $customerNote,
                pickupLocation: $pickupLocation,
                deliverySlot: $deliverySlot,
                useStoreCredit: $useStoreCredit,
            );
        } catch (InsufficientStockException|DeliverySlotFullException|InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'checkout' => [$e->getMessage()],
            ]);
        }

        $order->load(['items', 'addresses', 'payments']);

        return (new CheckoutResultResource($order))
            ->withGateway($gateway)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Public order status by ULID — parity with OrderConfirmation, which has no
     * auth (the unguessable ULID is the capability token). Lets the app poll
     * after returning from the gateway.
     */
    public function status(Order $order): JsonResponse
    {
        $order->load(['items', 'payments', 'addresses']);

        $state = $order->payments->last()?->state?->value;

        return response()->json([
            'order' => new OrderResource($order),
            'payment_state' => $state,
            'status_message' => $this->statusMessage($state),
        ]);
    }

    /**
     * @param  array<string, mixed>  $billing
     * @return array{name: string, line1: string, line2: ?string, city: string, state: string, state_code: ?string, pincode: string, phone: ?string, gstin: ?string}
     */
    private function billingAddress(array $billing, ?string $phone): array
    {
        return [
            'name' => $billing['name'],
            'line1' => $billing['line1'],
            'line2' => $this->nullableString($billing['line2'] ?? null),
            'city' => $billing['city'],
            'state' => $billing['state'],
            'state_code' => $this->nullableString($billing['state_code'] ?? null),
            'pincode' => $billing['pincode'],
            'phone' => $this->nullableString($billing['phone'] ?? null) ?? $phone,
            'gstin' => $this->nullableString($billing['gstin'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $shipping
     * @return array{name: string, line1: string, line2: ?string, city: string, state: string, state_code: ?string, pincode: string, phone: ?string}
     */
    private function shippingAddress(array $shipping, ?string $phone): array
    {
        return [
            'name' => $shipping['name'],
            'line1' => $shipping['line1'],
            'line2' => $this->nullableString($shipping['line2'] ?? null),
            'city' => $shipping['city'],
            'state' => $shipping['state'],
            'state_code' => $this->nullableString($shipping['state_code'] ?? null),
            'pincode' => $shipping['pincode'],
            'phone' => $this->nullableString($shipping['phone'] ?? null) ?? $phone,
        ];
    }

    private function nullableString(?string $value): ?string
    {
        return $value !== null && $value !== '' ? $value : null;
    }

    private function statusMessage(?string $state): string
    {
        return match ($state) {
            'processing', 'verifying' => "We're confirming your payment. This usually only takes a moment.",
            'paid' => 'Payment received. Thank you for your order!',
            'failed' => 'Your payment did not go through. Please contact us or try again.',
            'manual_review' => 'Your payment is under manual review. We will update you shortly.',
            'expired' => 'Your payment attempt expired. Please contact us to complete your order.',
            default => 'Your order has been placed.',
        };
    }
}
