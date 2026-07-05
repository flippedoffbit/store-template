<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// mobilePurchasableVariant() and mobileAddressPayload() live in tests/Pest.php
// so they are shared across the mobile API test suite.

test('a guest can add an item to the cart and receives a cart token', function () {
    $variant = mobilePurchasableVariant();

    $response = $this->postJson('/api/mobile/v1/cart/items', [
        'product_variant_id' => $variant->id,
        'quantity' => 2,
    ])->assertSuccessful();

    $token = $response->json('data.cart_token');
    expect($token)->not->toBeNull();
    expect($response->json('data.item_count'))->toBe(2);

    // The token round-trips: the same cart is returned on a follow-up read.
    $this->withHeaders(['X-Cart-Token' => $token])
        ->getJson('/api/mobile/v1/cart')
        ->assertOk()
        ->assertJsonPath('data.item_count', 2);
});

test('adding an out-of-stock variant is rejected', function () {
    $variant = mobilePurchasableVariant();
    $variant->inventoryItem->update(['on_hand' => 0]);

    $this->postJson('/api/mobile/v1/cart/items', [
        'product_variant_id' => $variant->id,
        'quantity' => 1,
    ])->assertStatus(422);
});

test('the quote endpoint returns shipping and tax for an address', function () {
    $variant = mobilePurchasableVariant();
    $add = $this->postJson('/api/mobile/v1/cart/items', ['product_variant_id' => $variant->id, 'quantity' => 1])->assertSuccessful();
    $token = $add->json('data.cart_token');

    $response = $this->withHeaders(['X-Cart-Token' => $token])
        ->postJson('/api/mobile/v1/cart/quote', mobileAddressPayload())
        ->assertOk();

    expect($response->json('data.totals.shipping_total.paise'))->toBe(5000);
    expect($response->json('data.totals.grand_total.paise'))->toBeGreaterThan(100000);
});

test('a guest can complete checkout and poll the order status', function () {
    $variant = mobilePurchasableVariant();
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake', 'is_enabled' => true]);

    $add = $this->postJson('/api/mobile/v1/cart/items', ['product_variant_id' => $variant->id, 'quantity' => 2])->assertSuccessful();
    $token = $add->json('data.cart_token');

    $response = $this->withHeaders(['X-Cart-Token' => $token])->postJson('/api/mobile/v1/checkout', [
        'email' => 'guest@example.com',
        'billing' => mobileAddressPayload(),
        'ship_to_billing' => true,
        'payment_gateway_id' => $gateway->id,
    ])->assertCreated();

    $order = Order::first();
    expect($order)->not->toBeNull();
    expect($order->status)->toBe(OrderStatus::AwaitingPayment);
    expect($order->payments)->toHaveCount(1);

    // Public status polling by ULID (guest-safe).
    $this->getJson('/api/mobile/v1/orders/'.$order->ulid.'/status')
        ->assertOk()
        ->assertJsonPath('order.ulid', $order->ulid)
        ->assertJsonStructure(['order', 'payment_state', 'status_message']);
});

test('payment gateways and shipping options are listable', function () {
    mobilePurchasableVariant();
    PaymentGateway::factory()->create(['driver' => 'fake', 'is_enabled' => true]);

    $this->getJson('/api/mobile/v1/checkout/payment-gateways')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/mobile/v1/checkout/shipping-options?pincode=400001')->assertOk();
});
