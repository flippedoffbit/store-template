<?php

use App\Domain\Pricing\CartPricingService;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\CouponTarget;
use App\Models\HsnCode;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Models\ShippingZonePincode;
use App\Models\TaxClass;
use App\Models\TaxZone;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('prices a multi-line cart end-to-end: discount allocation, GST split, and shipping', function () {
    TaxZone::factory()->create(['state_code' => '27']);

    $standard = TaxClass::factory()->create(['name' => 'Standard', 'slug' => 'standard']);
    $hsnA = HsnCode::factory()->create(['gst_rate_bps' => 1800]);
    $hsnB = HsnCode::factory()->create(['gst_rate_bps' => 500]);

    $productA = Product::factory()->create(['hsn_code_id' => $hsnA->id, 'tax_class_id' => $standard->id]);
    $productB = Product::factory()->create(['hsn_code_id' => $hsnB->id, 'tax_class_id' => $standard->id]);

    $variantA = ProductVariant::factory()->create(['product_id' => $productA->id, 'price_paise' => 100000, 'weight_grams' => 500]);
    $variantB = ProductVariant::factory()->create(['product_id' => $productB->id, 'price_paise' => 50000, 'weight_grams' => 300]);

    $cart = Cart::factory()->create(['user_id' => null]);
    CartItem::factory()->create(['cart_id' => $cart->id, 'product_variant_id' => $variantA->id, 'quantity' => 2, 'unit_price_paise' => 1]);
    CartItem::factory()->create(['cart_id' => $cart->id, 'product_variant_id' => $variantB->id, 'quantity' => 1, 'unit_price_paise' => 1]);

    $coupon = Coupon::factory()->create(['type' => 'percentage', 'value' => 1000, 'applies_to' => 'cart']);
    $cart->update(['coupon_id' => $coupon->id]);

    $zone = ShippingZone::factory()->create(['strategy' => 'flat', 'free_shipping_threshold_paise' => null]);
    ShippingZonePincode::factory()->create(['shipping_zone_id' => $zone->id, 'pincode_start' => '400000', 'pincode_end' => '400999']);
    ShippingRate::factory()->create(['shipping_zone_id' => $zone->id, 'rate_paise' => 6900]);

    $address = Address::factory()->create(['state_code' => '27', 'pincode' => '400001']);

    $totals = app(CartPricingService::class)->price($cart->fresh(), $address);

    // Line subtotals: (100000 * 2) + (50000 * 1) = 250000
    expect($totals->subtotal->paise())->toBe(250000)
        // 10% of 250000
        ->and($totals->discountTotal->paise())->toBe(25000)
        // discount allocated pro-rata (20000/5000), tax computed on the post-discount base
        // line A: (200000-20000) * 18% = 32400 -> 16200/16200 CGST/SGST
        // line B: (50000-5000) * 5% = 2250 -> 1125/1125 CGST/SGST
        ->and($totals->cgstTotal->paise())->toBe(17325)
        ->and($totals->sgstTotal->paise())->toBe(17325)
        ->and($totals->igstTotal->paise())->toBe(0)
        ->and($totals->taxTotal()->paise())->toBe(34650)
        ->and($totals->shippingTotal->paise())->toBe(6900)
        ->and($totals->grandTotal->paise())->toBe(266550)
        ->and($totals->lines)->toHaveCount(2);
});

test('a coupon-driven free-shipping override zeroes the shipping cost', function () {
    $product = Product::factory()->create();
    $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'price_paise' => 100000]);

    $cart = Cart::factory()->create(['user_id' => null]);
    CartItem::factory()->create(['cart_id' => $cart->id, 'product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price_paise' => 1]);

    $coupon = Coupon::factory()->create(['type' => 'free_shipping', 'value' => 0, 'applies_to' => 'cart']);
    $cart->update(['coupon_id' => $coupon->id]);

    $zone = ShippingZone::factory()->create(['strategy' => 'flat', 'free_shipping_threshold_paise' => null]);
    ShippingZonePincode::factory()->create(['shipping_zone_id' => $zone->id, 'pincode_start' => '400000', 'pincode_end' => '400999']);
    ShippingRate::factory()->create(['shipping_zone_id' => $zone->id, 'rate_paise' => 6900]);

    $address = Address::factory()->create(['pincode' => '400001']);

    $totals = app(CartPricingService::class)->price($cart->fresh(), $address);

    expect($totals->shippingTotal->paise())->toBe(0);
});

test('tax-inclusive pricing does not double-count GST in the grand total', function () {
    Setting::create(['group' => 'tax', 'key' => 'prices_include_tax', 'value' => true]);

    TaxZone::factory()->create(['state_code' => '27']);
    $standard = TaxClass::factory()->create(['name' => 'Standard', 'slug' => 'standard']);
    $hsn = HsnCode::factory()->create(['gst_rate_bps' => 1800]);

    $product = Product::factory()->create(['hsn_code_id' => $hsn->id, 'tax_class_id' => $standard->id]);
    // Gross, tax-inclusive unit price: ₹118 = ₹100 + 18% GST.
    $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'price_paise' => 11800]);

    $cart = Cart::factory()->create(['user_id' => null]);
    CartItem::factory()->create(['cart_id' => $cart->id, 'product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price_paise' => 1]);

    $totals = app(CartPricingService::class)->price($cart->fresh());

    // Subtotal is the gross price; GST is the amount *extracted* from it, not
    // added on top — so the grand total equals the subtotal.
    expect($totals->subtotal->paise())->toBe(11800)
        ->and($totals->taxTotal()->paise())->toBe(1800)
        ->and($totals->grandTotal->paise())->toBe(11800);
});

test('a category-scoped coupon discounts only eligible lines and taxes them correctly', function () {
    TaxZone::factory()->create(['state_code' => '27']);
    $standard = TaxClass::factory()->create(['name' => 'Standard', 'slug' => 'standard']);
    $hsnA = HsnCode::factory()->create(['gst_rate_bps' => 1800]);
    $hsnB = HsnCode::factory()->create(['gst_rate_bps' => 500]);

    $category = Category::factory()->create();

    $productA = Product::factory()->create(['hsn_code_id' => $hsnA->id, 'tax_class_id' => $standard->id]);
    $productA->categories()->attach($category->id);
    $productB = Product::factory()->create(['hsn_code_id' => $hsnB->id, 'tax_class_id' => $standard->id]);

    $variantA = ProductVariant::factory()->create(['product_id' => $productA->id, 'price_paise' => 100000]);
    $variantB = ProductVariant::factory()->create(['product_id' => $productB->id, 'price_paise' => 100000]);

    $cart = Cart::factory()->create(['user_id' => null]);
    CartItem::factory()->create(['cart_id' => $cart->id, 'product_variant_id' => $variantA->id, 'quantity' => 1, 'unit_price_paise' => 1]);
    CartItem::factory()->create(['cart_id' => $cart->id, 'product_variant_id' => $variantB->id, 'quantity' => 1, 'unit_price_paise' => 1]);

    $coupon = Coupon::factory()->create(['type' => 'percentage', 'value' => 1000, 'applies_to' => 'category']);
    CouponTarget::create(['coupon_id' => $coupon->id, 'target_type' => 'category', 'target_id' => $category->id]);
    $cart->update(['coupon_id' => $coupon->id]);

    $totals = app(CartPricingService::class)->price($cart->fresh());

    // 10% is computed on the eligible (category-X, line A) subtotal only.
    expect($totals->discountTotal->paise())->toBe(10000);

    $lineA = collect($totals->lines)->firstWhere(fn ($l) => $l->line->productId === $productA->id);
    $lineB = collect($totals->lines)->firstWhere(fn ($l) => $l->line->productId === $productB->id);

    // The whole discount lands on line A; line B (ineligible) keeps its full base.
    expect($lineA->discountAllocated->paise())->toBe(10000)
        ->and($lineB->discountAllocated->paise())->toBe(0)
        // line A: (100000-10000) * 18% = 16200; line B: 100000 * 5% = 5000
        ->and($totals->taxTotal()->paise())->toBe(21200);
});

test('a zone free-shipping threshold zeroes shipping once the cart subtotal clears it', function () {
    $product = Product::factory()->create();
    $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'price_paise' => 300000]);

    $cart = Cart::factory()->create(['user_id' => null]);
    CartItem::factory()->create(['cart_id' => $cart->id, 'product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price_paise' => 1]);

    $zone = ShippingZone::factory()->create(['strategy' => 'flat', 'free_shipping_threshold_paise' => 200000]);
    ShippingZonePincode::factory()->create(['shipping_zone_id' => $zone->id, 'pincode_start' => '400000', 'pincode_end' => '400999']);
    ShippingRate::factory()->create(['shipping_zone_id' => $zone->id, 'rate_paise' => 6900]);

    $address = Address::factory()->create(['pincode' => '400001']);

    $totals = app(CartPricingService::class)->price($cart->fresh(), $address);

    expect($totals->shippingTotal->paise())->toBe(0);
});
