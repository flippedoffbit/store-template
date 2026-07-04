<?php

use App\Support\Money;

test('ofPaise and paise round-trip', function () {
    expect(Money::ofPaise(12345)->paise())->toBe(12345);
});

test('ofRupees parses whole, fractional, and negative amounts', function () {
    expect(Money::ofRupees('1234.56')->paise())->toBe(123456)
        ->and(Money::ofRupees('5')->paise())->toBe(500)
        ->and(Money::ofRupees('0.5')->paise())->toBe(50)
        ->and(Money::ofRupees('-99.99')->paise())->toBe(-9999);
});

test('ofRupees rejects malformed input', function () {
    Money::ofRupees('12.345');
})->throws(InvalidArgumentException::class);

test('add and subtract', function () {
    $a = Money::ofPaise(1000);
    $b = Money::ofPaise(300);

    expect($a->add($b)->paise())->toBe(1300)
        ->and($a->subtract($b)->paise())->toBe(700)
        ->and($b->subtract($a)->paise())->toBe(-700);
});

test('negate and abs', function () {
    $positive = Money::ofPaise(500);
    $negative = Money::ofPaise(-500);

    expect($positive->negate()->paise())->toBe(-500)
        ->and($negative->negate()->paise())->toBe(500)
        ->and($negative->abs()->paise())->toBe(500);
});

test('multiplyByBps applies GST-style rates with half-up rounding', function () {
    // 18% GST on ₹100.00
    expect(Money::ofPaise(10000)->multiplyByBps(1800)->paise())->toBe(1800);

    // Rounding: 33 paise * 1800 bps = 5.94 -> rounds to 6
    expect(Money::ofPaise(33)->multiplyByBps(1800)->paise())->toBe(6);

    // Negative amounts (refund/credit adjustments) preserve sign
    expect(Money::ofPaise(-10000)->multiplyByBps(1800)->paise())->toBe(-1800);
});

test('multiply scales by an exact integer factor', function () {
    expect(Money::ofPaise(29900)->multiply(3)->paise())->toBe(89700)
        ->and(Money::ofPaise(-500)->multiply(2)->paise())->toBe(-1000)
        ->and(Money::ofPaise(100)->multiply(0)->paise())->toBe(0);
});

test('comparisons', function () {
    $a = Money::ofPaise(100);
    $b = Money::ofPaise(200);

    expect($a->equals(Money::ofPaise(100)))->toBeTrue()
        ->and($a->lessThan($b))->toBeTrue()
        ->and($b->greaterThan($a))->toBeTrue()
        ->and($a->compareTo($b))->toBe(-1);
});

test('isZero, isPositive, isNegative', function () {
    expect(Money::zero()->isZero())->toBeTrue()
        ->and(Money::ofPaise(1)->isPositive())->toBeTrue()
        ->and(Money::ofPaise(-1)->isNegative())->toBeTrue();
});

test('toRupeesString formats without symbol or separators', function () {
    expect(Money::ofPaise(123456)->toRupeesString())->toBe('1234.56')
        ->and(Money::ofPaise(-9999)->toRupeesString())->toBe('-99.99')
        ->and(Money::ofPaise(5)->toRupeesString())->toBe('0.05');
});

test('format includes the rupee symbol and thousands separators', function () {
    expect(Money::ofPaise(123456789)->format())->toBe("\u{20b9}12,34,567.89");
});
