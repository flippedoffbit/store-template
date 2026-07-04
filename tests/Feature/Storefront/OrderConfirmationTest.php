<?php

use App\Enums\OrderCreatedVia;
use App\Enums\PaymentState;
use App\Livewire\Storefront\OrderConfirmation;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function confirmationFixture(array $paymentState = ['state' => PaymentState::Processing]): Order
{
    $order = Order::factory()->create([
        'number' => 'ORD-TEST-0001',
        'email' => 'buyer@example.com',
        'status' => 'awaiting_payment',
        'items_subtotal_paise' => 200000,
        'discount_total_paise' => 0,
        'shipping_total_paise' => 5000,
        'tax_total_paise' => 36000,
        'grand_total_paise' => 241000,
        'created_via' => OrderCreatedVia::Storefront,
    ]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'name' => 'Aurora Desk Lamp',
        'quantity' => 2,
        'unit_price_paise' => 100000,
        'line_subtotal_paise' => 200000,
        'line_total_paise' => 241000,
    ]);

    OrderAddress::factory()->create([
        'order_id' => $order->id,
        'type' => 'shipping',
        'name' => 'Jane Doe',
        'city' => 'Mumbai',
        'state' => 'Maharashtra',
        'pincode' => '400001',
    ]);

    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    Payment::factory()->create([
        'order_id' => $order->id,
        'payment_gateway_id' => $gateway->id,
        'amount_paise' => 241000,
        ...$paymentState,
    ]);

    return $order->fresh(['items', 'payments', 'addresses']);
}

test('the confirmation page renders order number, line items and totals', function () {
    $order = confirmationFixture();

    Livewire::test(OrderConfirmation::class, ['order' => $order])
        ->assertSee('ORD-TEST-0001')
        ->assertSee('Aurora Desk Lamp')
        ->assertSee('₹2,410.00');
});

test('a processing payment shows a confirming message', function () {
    $order = confirmationFixture(['state' => PaymentState::Processing]);

    Livewire::test(OrderConfirmation::class, ['order' => $order])
        ->assertSee("We're confirming your payment");
});

test('a paid payment shows a payment received message', function () {
    $order = confirmationFixture(['state' => PaymentState::Paid]);

    Livewire::test(OrderConfirmation::class, ['order' => $order])
        ->assertSee('Payment received');
});

test('a failed payment shows a failure message', function () {
    $order = confirmationFixture(['state' => PaymentState::Failed]);

    Livewire::test(OrderConfirmation::class, ['order' => $order])
        ->assertSee('did not go through');
});
