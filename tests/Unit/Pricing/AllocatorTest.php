<?php

use App\Domain\Pricing\Allocator;

test('shares sum exactly to the total with no remainder', function () {
    $shares = Allocator::proRata(100, [33, 33, 34]);

    expect(array_sum($shares))->toBe(100)
        ->and($shares)->toBe([33, 33, 34]);
});

test('largest-remainder method distributes leftover paise without losing any', function () {
    $shares = Allocator::proRata(10, [1, 1, 1]);

    expect(array_sum($shares))->toBe(10)
        // ties broken in original order thanks to PHP's stable sort
        ->and($shares)->toBe([4, 3, 3]);
});

test('zero total allocates nothing', function () {
    expect(Allocator::proRata(0, [10, 20]))->toBe([0, 0]);
});

test('zero weights allocate nothing even with a positive total', function () {
    expect(Allocator::proRata(100, [0, 0]))->toBe([0, 0]);
});

test('a single weight receives the entire total', function () {
    expect(Allocator::proRata(100, [50]))->toBe([100]);
});
