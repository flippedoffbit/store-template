<?php

namespace App\Domain\Orders\Services;

use App\Domain\Inventory\Services\StockReservationService;
use App\Domain\Pricing\CartPricingService;
use App\Domain\Pricing\LineTotal;
use App\Domain\Pricing\Shipping\ShippingZoneResolver;
use App\Enums\ActorType;
use App\Enums\CartStatus;
use App\Enums\OrderAddressType;
use App\Enums\OrderCreatedVia;
use App\Enums\OrderEventType;
use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\DeliverySlot;
use App\Models\Order;
use App\Models\PickupLocation;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OrderCreationService
{
    public function __construct(
        private readonly CartPricingService $pricingService,
        private readonly ShippingZoneResolver $shippingZoneResolver,
        private readonly StockReservationService $reservationService,
        private readonly OrderNumberGenerator $numberGenerator,
        private readonly DeliverySlotBookingService $slotBookingService,
    ) {}

    /**
     * @param  array{name: string, line1: string, line2?: ?string, city: string, state: string, state_code?: ?string, pincode: string, country?: string, phone?: ?string, gstin?: ?string}  $billingAddress
     * @param  array{name: string, line1: string, line2?: ?string, city: string, state: string, state_code?: ?string, pincode: string, country?: string, phone?: ?string, gstin?: ?string}|null  $shippingAddress
     */
    public function createFromCart(
        Cart $cart,
        string $email,
        array $billingAddress,
        ?array $shippingAddress = null,
        OrderCreatedVia $createdVia = OrderCreatedVia::Storefront,
        ?string $phone = null,
        ?string $customerNote = null,
        array $meta = [],
        ?PickupLocation $pickupLocation = null,
        ?DeliverySlot $deliverySlot = null,
    ): Order {
        if ($pickupLocation === null && $shippingAddress === null) {
            throw new InvalidArgumentException('A shipping address is required unless picking up locally.');
        }

        $shippingAddressModel = $shippingAddress !== null ? new Address($shippingAddress) : null;
        $totals = $this->pricingService->price($cart, $shippingAddressModel);

        return DB::transaction(function () use (
            $cart, $email, $billingAddress, $shippingAddress, $createdVia, $phone,
            $customerNote, $meta, $pickupLocation, $deliverySlot, $totals,
        ) {
            $order = Order::create([
                'number' => $this->numberGenerator->generate(),
                'user_id' => $cart->user_id,
                'email' => $email,
                'phone' => $phone,
                'status' => OrderStatus::Pending,
                'currency' => $cart->currency,
                'items_subtotal_paise' => $totals->subtotal,
                'discount_total_paise' => $totals->discountTotal,
                'shipping_total_paise' => $totals->shippingTotal,
                'tax_total_paise' => $totals->taxTotal(),
                'fee_total_paise' => Money::zero(),
                'grand_total_paise' => $totals->grandTotal,
                'paid_total_paise' => Money::zero(),
                'refunded_total_paise' => Money::zero(),
                'coupon_id' => $cart->coupon_id,
                'coupon_code' => $cart->coupon?->code,
                'shipping_method' => $this->resolveShippingMethodLabel($pickupLocation, $shippingAddress),
                'created_via' => $createdVia,
                'is_editable' => true,
                'customer_note' => $customerNote,
                'pickup_location_id' => $pickupLocation?->id,
                'delivery_slot_id' => $deliverySlot?->id,
                'placed_at' => now(),
                'meta' => $meta,
            ]);

            foreach ($totals->lines as $lineTotal) {
                $this->createOrderItem($order, $lineTotal);
            }

            $this->createAddress($order, OrderAddressType::Billing, $billingAddress);

            if ($shippingAddress !== null) {
                $this->createAddress($order, OrderAddressType::Shipping, $shippingAddress);
            }

            if ($deliverySlot !== null) {
                $this->slotBookingService->book($deliverySlot);
            }

            $this->reservationService->reserve($order);
            $this->recordCouponRedemption($order, $cart, $totals->discountTotal);

            $order->events()->create([
                'type' => OrderEventType::Placed,
                'title' => 'Order placed',
                'actor_type' => $createdVia === OrderCreatedVia::Storefront ? ActorType::User : ActorType::Admin,
                'created_at' => now(),
            ]);

            $cart->update(['status' => CartStatus::Converted]);

            return $order->fresh(['items', 'addresses']);
        });
    }

    /**
     * Books the coupon against its usage limits. Without this, `used_count` and
     * the per-user `coupon_redemptions` rows that CouponEligibilityChecker
     * reads are never written, so a single/limited-use coupon could be redeemed
     * an unlimited number of times. Runs inside the creation transaction and
     * locks the coupon row so concurrent checkouts can't both take the last use.
     */
    private function recordCouponRedemption(Order $order, Cart $cart, Money $discount): void
    {
        if ($cart->coupon_id === null) {
            return;
        }

        $coupon = Coupon::query()->lockForUpdate()->find($cart->coupon_id);

        if ($coupon === null) {
            return;
        }

        $coupon->increment('used_count');

        CouponRedemption::create([
            'coupon_id' => $coupon->id,
            'user_id' => $cart->user_id,
            'order_id' => $order->id,
            'discount_paise' => $discount,
            'redeemed_at' => now(),
        ]);
    }

    private function createOrderItem(Order $order, LineTotal $lineTotal): void
    {
        $line = $lineTotal->line;
        $variant = $line->cartItem->productVariant;
        $product = $variant->product;

        $order->items()->create([
            'product_id' => $line->productId,
            'product_variant_id' => $line->variantId,
            'name' => $product->name,
            'variant_name' => $variant->name,
            'sku' => $variant->sku,
            'image_path' => $variant->image?->path,
            'hsn_code' => $line->hsnCode?->code,
            'unit_price_paise' => $line->unitPrice,
            'quantity' => $line->quantity,
            'line_subtotal_paise' => $lineTotal->lineSubtotal,
            'discount_paise' => $lineTotal->discountAllocated,
            'tax_rate_bps' => $lineTotal->tax->rateBps,
            'tax_paise' => $lineTotal->tax->taxTotal(),
            'cgst_paise' => $lineTotal->tax->cgst,
            'sgst_paise' => $lineTotal->tax->sgst,
            'igst_paise' => $lineTotal->tax->igst,
            'line_total_paise' => $lineTotal->total(),
            'attributes_snapshot' => $variant->attributeValues->map(fn ($value) => [
                'attribute_id' => $value->attribute_id,
                'attribute' => $value->attribute?->name,
                'value' => $value->value,
                'label' => $value->label,
            ])->all(),
        ]);
    }

    private function createAddress(Order $order, OrderAddressType $type, array $data): void
    {
        $order->addresses()->create([
            'type' => $type,
            'name' => $data['name'],
            'line1' => $data['line1'],
            'line2' => $data['line2'] ?? null,
            'city' => $data['city'],
            'state' => $data['state'],
            'state_code' => $data['state_code'] ?? null,
            'pincode' => $data['pincode'],
            'country' => $data['country'] ?? 'IN',
            'phone' => $data['phone'] ?? null,
            'gstin' => $data['gstin'] ?? null,
        ]);
    }

    private function resolveShippingMethodLabel(?PickupLocation $pickupLocation, ?array $shippingAddress): ?string
    {
        if ($pickupLocation !== null) {
            return "Pickup: {$pickupLocation->name}";
        }

        if ($shippingAddress === null) {
            return null;
        }

        return $this->shippingZoneResolver->resolveByPincode($shippingAddress['pincode'])?->name;
    }
}
