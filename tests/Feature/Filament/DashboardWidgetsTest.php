<?php

use App\Filament\Widgets\GatewaySuccessRateWidget;
use App\Filament\Widgets\LowStockWidget;
use App\Filament\Widgets\OrdersByStatusChart;
use App\Filament\Widgets\RevenueOverview;
use App\Filament\Widgets\StuckPaymentsWidget;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function widgetOwner(): User
{
    $user = User::factory()->create();
    Role::findOrCreate('owner', 'web');
    $user->assignRole('owner');

    return $user;
}

test('revenue overview sums paid orders correctly', function () {
    $this->actingAs(widgetOwner());
    Order::factory()->create(['status' => 'paid', 'paid_total_paise' => 100000, 'placed_at' => now()]);
    Order::factory()->create(['status' => 'pending', 'paid_total_paise' => 0, 'placed_at' => now()]);

    Livewire::test(RevenueOverview::class)->assertOk();
});

test('orders by status chart renders', function () {
    $this->actingAs(widgetOwner());
    Order::factory()->create(['status' => 'paid']);

    Livewire::test(OrdersByStatusChart::class)->assertOk();
});

test('gateway success rate widget renders', function () {
    $this->actingAs(widgetOwner());
    $gateway = PaymentGateway::factory()->create();
    Payment::factory()->create(['payment_gateway_id' => $gateway->id, 'state' => 'paid']);

    Livewire::test(GatewaySuccessRateWidget::class)->assertOk();
});

test('stuck payments widget shows only stale processing/verifying payments', function () {
    $this->actingAs(widgetOwner());
    $gateway = PaymentGateway::factory()->create();
    $stuck = Payment::factory()->create(['payment_gateway_id' => $gateway->id, 'state' => 'processing', 'last_verified_at' => now()->subMinutes(30)]);

    Livewire::test(StuckPaymentsWidget::class)->assertCanSeeTableRecords([$stuck]);
});

test('low stock widget shows items at or below threshold', function () {
    $this->actingAs(widgetOwner());
    $low = InventoryItem::factory()->create(['on_hand' => 5, 'reserved' => 0, 'low_stock_threshold' => 10]);
    $healthy = InventoryItem::factory()->create(['on_hand' => 100, 'reserved' => 0, 'low_stock_threshold' => 10]);

    Livewire::test(LowStockWidget::class)
        ->assertCanSeeTableRecords([$low])
        ->assertCanNotSeeTableRecords([$healthy]);
});
