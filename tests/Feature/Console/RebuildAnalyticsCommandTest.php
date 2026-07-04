<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStat;
use App\Models\ProductLookup;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('rebuilds order_stats and product_lookup from orders', function () {
    $order = Order::factory()->create([
        'status' => 'paid',
        'items_subtotal_paise' => 100000,
        'discount_total_paise' => 10000,
        'tax_total_paise' => 18000,
        'shipping_total_paise' => 5000,
        'refunded_total_paise' => 0,
        'coupon_code' => 'SAVE10',
        'placed_at' => now(),
    ]);
    $item = OrderItem::factory()->create(['order_id' => $order->id, 'quantity' => 2, 'line_total_paise' => 90000, 'discount_paise' => 10000]);

    $this->artisan('analytics:rebuild')->assertSuccessful();

    $stat = OrderStat::where('order_id', $order->id)->first();
    expect($stat)->not->toBeNull()
        ->and($stat->net_total_paise->paise())->toBe(90000)
        ->and($stat->num_items)->toBe(2);

    $lookup = ProductLookup::where('order_item_id', $item->id)->first();
    expect($lookup)->not->toBeNull()
        ->and($lookup->net_revenue_paise->paise())->toBe(80000)
        ->and($lookup->coupon_code)->toBe('SAVE10');
});

test('rerunning is safe and does not duplicate rows', function () {
    $order = Order::factory()->create(['placed_at' => now()]);
    OrderItem::factory()->create(['order_id' => $order->id]);

    $this->artisan('analytics:rebuild')->assertSuccessful();
    $this->artisan('analytics:rebuild')->assertSuccessful();

    expect(OrderStat::where('order_id', $order->id)->count())->toBe(1);
});
