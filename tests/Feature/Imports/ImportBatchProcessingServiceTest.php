<?php

use App\Domain\Imports\Services\ImportBatchProcessingService;
use App\Enums\ImportBatchStatus;
use App\Enums\ImportStagingStatus;
use App\Models\CurrencyRate;
use App\Models\ImportBatch;
use App\Models\ImportSource;
use App\Models\ImportStaging;
use App\Models\NotificationLog;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    CurrencyRate::factory()->create(['from_currency' => 'USD', 'to_currency' => 'INR', 'rate_bps' => 830000, 'effective_from' => now()->subDay()]);
});

function csvImportSource(string $csv, array $overrides = []): ImportSource
{
    $path = tempnam(sys_get_temp_dir(), 'import_batch_');
    file_put_contents($path, $csv);

    return ImportSource::factory()->create(array_merge([
        'driver' => 'csv',
        'source_currency' => 'USD',
        'price_rule' => ['markup_pct' => 10],
        'config' => ['path' => $path, 'field_mapping' => ['name' => 'title', 'sku' => 'item_id', 'price' => 'cost']],
    ], $overrides));
}

test('a successful run stages every row and completes the batch', function () {
    $source = csvImportSource("title,item_id,cost\nWidget,SKU-1,10.00\nGadget,SKU-2,20.00\n");

    $batch = app(ImportBatchProcessingService::class)->run($source);

    expect($batch->status)->toBe(ImportBatchStatus::Completed)
        ->and($batch->total_rows)->toBe(2)
        ->and($batch->staged_count)->toBe(2)
        ->and(ImportStaging::where('import_batch_id', $batch->id)->count())->toBe(2);

    $staging = ImportStaging::where('source_sku', 'SKU-1')->first();

    expect($staging->status)->toBe(ImportStagingStatus::Pending)
        ->and($staging->computed_price_paise->toRupeesString())->toBe('913.00'); // 10 USD -> 830.00 INR, +10% = 913.00
});

test('a row missing required fields is staged with validation errors and no computed price', function () {
    $source = csvImportSource("title,item_id,cost\n,,\n");

    $batch = app(ImportBatchProcessingService::class)->run($source);
    $staging = ImportStaging::where('import_batch_id', $batch->id)->first();

    expect($batch->status)->toBe(ImportBatchStatus::Completed)
        ->and($staging->status)->toBe(ImportStagingStatus::Pending)
        ->and($staging->validation_errors)->toHaveKeys(['name', 'sku', 'price'])
        ->and($staging->computed_price_paise)->toBeNull();
});

test('a row matching an existing product sku is flagged as a duplicate', function () {
    $product = Product::factory()->create(['sku' => 'SKU-1']);
    $source = csvImportSource("title,item_id,cost\nWidget,SKU-1,10.00\n");

    $batch = app(ImportBatchProcessingService::class)->run($source);
    $staging = ImportStaging::where('import_batch_id', $batch->id)->first();

    expect($staging->status)->toBe(ImportStagingStatus::Duplicate)
        ->and($staging->duplicate_of_product_id)->toBe($product->id);
});

test('a driver failure marks the batch failed with the error message recorded', function () {
    $source = ImportSource::factory()->create([
        'driver' => 'csv',
        'config' => ['path' => '/nonexistent/path.csv'],
    ]);

    $batch = app(ImportBatchProcessingService::class)->run($source);

    expect($batch->status)->toBe(ImportBatchStatus::Failed)
        ->and($batch->error)->not->toBeNull();

    expect(NotificationLog::where('notifiable_id', $batch->id)->where('notifiable_type', ImportBatch::class)->where('type', 'admin_import_failure')->exists())->toBeTrue();
});
