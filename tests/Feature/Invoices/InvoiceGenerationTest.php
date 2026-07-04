<?php

use App\Domain\Invoices\Services\InvoiceService;
use App\Jobs\GenerateOrderInvoiceJob;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('generating an invoice renders a PDF and stamps the order meta', function () {
    Storage::fake('local');

    $order = Order::factory()->create([
        'items_subtotal_paise' => 10000,
        'discount_total_paise' => 0,
        'shipping_total_paise' => 0,
        'tax_total_paise' => 0,
        'grand_total_paise' => 10000,
    ]);
    OrderItem::factory()->create(['order_id' => $order->id]);
    OrderAddress::factory()->create(['order_id' => $order->id, 'type' => 'billing']);
    OrderAddress::factory()->create(['order_id' => $order->id, 'type' => 'shipping']);

    $path = app(InvoiceService::class)->generate($order);

    Storage::disk('local')->assertExists($path);

    $fresh = $order->fresh();
    expect($fresh->meta['invoice_path'])->toBe($path)
        ->and($fresh->meta['invoice_number'])->toStartWith('INV-')
        ->and($fresh->meta['invoice_generated_at'])->not->toBeNull();
});

test('the invoice job is idempotent — a second run does not regenerate', function () {
    Storage::fake('local');

    $order = Order::factory()->create([
        'items_subtotal_paise' => 10000,
        'discount_total_paise' => 0,
        'shipping_total_paise' => 0,
        'tax_total_paise' => 0,
        'grand_total_paise' => 10000,
    ]);
    OrderItem::factory()->create(['order_id' => $order->id]);

    (new GenerateOrderInvoiceJob($order->id))->handle(app(InvoiceService::class));
    $firstNumber = $order->fresh()->meta['invoice_number'];

    (new GenerateOrderInvoiceJob($order->id))->handle(app(InvoiceService::class));
    $secondNumber = $order->fresh()->meta['invoice_number'];

    expect($secondNumber)->toBe($firstNumber);
});

test('a missing order is a no-op for the invoice job', function () {
    Storage::fake('local');

    (new GenerateOrderInvoiceJob(999999))->handle(app(InvoiceService::class));

    Storage::disk('local')->assertDirectoryEmpty('invoices');
});
