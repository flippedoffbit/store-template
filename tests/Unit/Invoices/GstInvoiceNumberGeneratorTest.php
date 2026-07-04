<?php

use App\Domain\Invoices\Services\GstInvoiceNumberGenerator;
use App\Models\GstInvoiceCounter;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('sequential numbers increment within the same financial year', function () {
    $generator = new GstInvoiceNumberGenerator;

    $first = $generator->generate(now()->setMonth(6)->setDay(1));
    $second = $generator->generate(now()->setMonth(6)->setDay(2));

    expect($first)->toEndWith('-000001')
        ->and($second)->toEndWith('-000002');
});

test('financial year rolls over in April', function () {
    $generator = new GstInvoiceNumberGenerator;

    $marchInvoice = $generator->generate(now()->setYear(2026)->setMonth(3)->setDay(15));
    $aprilInvoice = $generator->generate(now()->setYear(2026)->setMonth(4)->setDay(1));

    expect($marchInvoice)->toContain('INV-2025-26-')
        ->and($aprilInvoice)->toContain('INV-2026-27-');
});

test('each financial year gets its own counter row starting at 1', function () {
    $generator = new GstInvoiceNumberGenerator;

    $generator->generate(now()->setYear(2026)->setMonth(5)->setDay(1));
    $generator->generate(now()->setYear(2027)->setMonth(5)->setDay(1));

    expect(GstInvoiceCounter::where('financial_year', '2026-27')->value('last_sequence'))->toBe(1)
        ->and(GstInvoiceCounter::where('financial_year', '2027-28')->value('last_sequence'))->toBe(1);
});
