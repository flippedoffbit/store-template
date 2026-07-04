<?php

use App\Domain\Subscriptions\Services\SubscriptionOrderFactory;
use App\Models\InventoryItem;
use App\Models\ProductVariant;
use App\Models\Subscription;
use App\Models\SubscriptionItem;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('createOrderForCycle builds an order from subscription items and reserves stock', function () {
    $variant = ProductVariant::factory()->create(['price_paise' => 50000]);
    InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 10, 'reserved' => 0]);
    $subscription = Subscription::factory()->create();
    SubscriptionItem::factory()->create(['subscription_id' => $subscription->id, 'product_variant_id' => $variant->id, 'quantity' => 2, 'unit_price_paise' => 50000]);

    $order = app(SubscriptionOrderFactory::class)->createOrderForCycle($subscription->fresh());

    expect($order->items_subtotal_paise->paise())->toBe(100000)
        ->and($order->grand_total_paise->paise())->toBe(100000)
        ->and($order->is_editable)->toBeTrue()
        ->and($order->created_via->value)->toBe('subscription')
        ->and($order->items)->toHaveCount(1)
        ->and(InventoryItem::where('product_variant_id', $variant->id)->first()->reserved)->toBe(2);
});

test('createProrationOrder builds a zero-total shell order with no items', function () {
    $subscription = Subscription::factory()->create();

    $order = app(SubscriptionOrderFactory::class)->createProrationOrder($subscription);

    expect($order->items_subtotal_paise->paise())->toBe(0)
        ->and($order->grand_total_paise->paise())->toBe(0)
        ->and($order->items)->toHaveCount(0);
});
