<?php

use App\Domain\Orders\Services\OrderNumberGenerator;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

afterEach(function () {
    Str::createRandomStringsNormally();
});

test('generates a prefixed, dated order number', function () {
    $number = app(OrderNumberGenerator::class)->generate();

    expect($number)->toStartWith('ORD-'.now()->format('Ymd').'-')
        ->and($number)->toMatch('/^ORD-\d{8}-[A-Z0-9]{6}$/');
});

test('retries past a collision and returns the next free number', function () {
    $taken = 'ORD-'.now()->format('Ymd').'-AAAAAA';
    Order::factory()->create(['number' => $taken]);

    // Set the suffix sequence only now, so the generator (not the factory)
    // consumes it: first suffix collides with $taken, the second is free.
    Str::createRandomStringsUsingSequence(['AAAAAA', 'BBBBBB']);

    $number = app(OrderNumberGenerator::class)->generate();

    expect($number)->toBe('ORD-'.now()->format('Ymd').'-BBBBBB');
});

test('throws once the collision-retry budget is exhausted', function () {
    // Every attempt yields the same suffix, which is already taken.
    Str::createRandomStringsUsing(fn () => 'AAAAAA');
    Order::factory()->create(['number' => 'ORD-'.now()->format('Ymd').'-AAAAAA']);

    expect(fn () => app(OrderNumberGenerator::class)->generate())
        ->toThrow(RuntimeException::class, 'Could not generate a unique order number.');
});
