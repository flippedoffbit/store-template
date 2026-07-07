<?php

use App\Domain\Orders\Exceptions\OrderNotEditableException;
use App\Domain\Orders\Services\OrderFeeService;
use App\Models\Order;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('adding a fee records it and rolls the amount into the order totals', function () {
    $order = Order::factory()->create([
        'is_editable' => true,
        'fee_total_paise' => 0,
        'grand_total_paise' => 100000,
    ]);

    $fee = app(OrderFeeService::class)->addFee($order, 'COD fee', Money::ofRupees('50'));

    expect($fee->name)->toBe('COD fee')
        ->and($fee->amount_paise->paise())->toBe(5000)
        ->and($fee->tax_paise->paise())->toBe(0)
        ->and($fee->taxable)->toBeFalse()
        ->and($order->fresh()->fee_total_paise->paise())->toBe(5000)
        ->and($order->fresh()->grand_total_paise->paise())->toBe(105000);
});

test('a taxable fee adds both the amount and its tax to the totals', function () {
    $order = Order::factory()->create([
        'is_editable' => true,
        'fee_total_paise' => 0,
        'grand_total_paise' => 0,
    ]);

    app(OrderFeeService::class)->addFee($order, 'Handling', Money::ofRupees('100'), Money::ofRupees('18'), true);

    $fresh = $order->fresh();

    expect($fresh->fee_total_paise->paise())->toBe(11800)
        ->and($fresh->grand_total_paise->paise())->toBe(11800)
        ->and($fresh->fees()->where('taxable', true)->exists())->toBeTrue();
});

test('fees added to two orders never bleed across order totals', function () {
    $service = app(OrderFeeService::class);
    $orderA = Order::factory()->create(['is_editable' => true, 'fee_total_paise' => 0, 'grand_total_paise' => 0]);
    $orderB = Order::factory()->create(['is_editable' => true, 'fee_total_paise' => 0, 'grand_total_paise' => 0]);

    $service->addFee($orderA, 'Fee A', Money::ofRupees('30'));
    $service->addFee($orderB, 'Fee B', Money::ofRupees('70'));

    expect($orderA->fresh()->fee_total_paise->paise())->toBe(3000)
        ->and($orderB->fresh()->fee_total_paise->paise())->toBe(7000);
});

test('adding a fee to a locked order throws and persists nothing', function () {
    $order = Order::factory()->create([
        'is_editable' => false,
        'fee_total_paise' => 0,
        'grand_total_paise' => 0,
    ]);

    expect(fn () => app(OrderFeeService::class)->addFee($order, 'Late fee', Money::ofRupees('10')))
        ->toThrow(OrderNotEditableException::class);

    expect($order->fresh()->fees()->count())->toBe(0)
        ->and($order->fresh()->fee_total_paise->paise())->toBe(0);
});
