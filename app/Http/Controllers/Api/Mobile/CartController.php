<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Domain\Pricing\CartPricingService;
use App\Http\Resources\Mobile\CartResource;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Stateless mirror of the storefront cart Livewire components (CartPage,
 * CartDrawer, ProductVariantPicker). Every mutation re-resolves the cart via
 * the base controller's resolveCart(), re-prices it with CartPricingService,
 * and returns the same CartResource envelope (with a live `totals` block). No
 * pricing/stock/coupon logic is reimplemented here — the Domain owns it.
 */
class CartController extends MobileController
{
    public function __construct(private readonly CartPricingService $pricing) {}

    public function show(Request $request): CartResource
    {
        $cart = $this->resolveCart($request);

        return $this->cartResponse($cart);
    }

    public function addItem(Request $request): CartResource
    {
        $data = $request->validate([
            'product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $cart = $this->resolveCart($request);
        $variant = ProductVariant::findOrFail($data['product_variant_id']);

        // Parity with ProductVariantPicker::addToCart — refuse out-of-stock.
        if ($variant->available() <= 0) {
            throw ValidationException::withMessages([
                'product_variant_id' => ['This item is currently out of stock.'],
            ]);
        }

        $item = $cart->items()->where('product_variant_id', $variant->id)->first();

        if ($item) {
            $item->update(['quantity' => $item->quantity + $data['quantity']]);
        } else {
            $cart->items()->create([
                'product_variant_id' => $variant->id,
                'quantity' => $data['quantity'],
                'unit_price_paise' => $variant->price_paise,
                'added_at' => now(),
            ]);
        }

        return $this->cartResponse($cart);
    }

    public function updateItem(Request $request, CartItem $item): CartResource
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer'],
        ]);

        $cart = $this->resolveCart($request);
        $this->assertOwnership($cart, $item);

        // Parity with HasCartMutations::setItemQuantity — zero or less removes.
        if ($data['quantity'] <= 0) {
            $item->delete();
        } else {
            $item->update(['quantity' => $data['quantity']]);
        }

        return $this->cartResponse($cart);
    }

    public function removeItem(Request $request, CartItem $item): CartResource
    {
        $cart = $this->resolveCart($request);
        $this->assertOwnership($cart, $item);

        $item->delete();

        return $this->cartResponse($cart);
    }

    public function applyCoupon(Request $request): CartResource
    {
        $data = $request->validate([
            'code' => ['required', 'string'],
        ]);

        $cart = $this->resolveCart($request);

        // Parity with CartPage::applyCoupon — existence check only; actual
        // eligibility is enforced during pricing, so we re-price and let the
        // client read totals.discount_total to see whether it applied.
        $coupon = Coupon::query()->where('code', $data['code'])->first();

        if ($coupon === null) {
            throw ValidationException::withMessages([
                'code' => ['Coupon could not be found.'],
            ]);
        }

        $cart->coupon_id = $coupon->id;
        $cart->save();

        return $this->cartResponse($cart);
    }

    public function removeCoupon(Request $request): CartResource
    {
        $cart = $this->resolveCart($request);

        $cart->coupon_id = null;
        $cart->save();

        return $this->cartResponse($cart);
    }

    /**
     * "Estimate shipping/tax" — prices the cart against a transient shipping
     * address so tax + shipping become populated (parity with Checkout's
     * totals computed once an address is known).
     */
    public function quote(Request $request): CartResource
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'line1' => ['required', 'string', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'state' => ['required', 'string', 'max:255'],
            'state_code' => ['nullable', 'string', 'max:10'],
            'pincode' => ['required', 'string', 'max:12'],
            'phone' => ['nullable', 'string', 'max:32'],
            'gstin' => ['nullable', 'string', 'max:32'],
        ]);

        $cart = $this->resolveCart($request);
        $address = new Address($data);

        return $this->cartResponse($cart, $address);
    }

    private function assertOwnership(Cart $cart, CartItem $item): void
    {
        abort_unless($item->cart_id === $cart->id, 404);
    }

    private function cartResponse(Cart $cart, ?Address $shippingAddress = null): CartResource
    {
        $cart->load(['items.productVariant.product.media', 'coupon']);

        $totals = $this->pricing->price($cart, $shippingAddress);

        return (new CartResource($cart))->withTotals($totals);
    }
}
