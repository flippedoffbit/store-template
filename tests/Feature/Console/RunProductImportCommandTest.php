<?php

use App\Enums\ImportBatchStatus;
use App\Models\CurrencyRate;
use App\Models\ImportBatch;
use App\Models\ImportSource;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('runs an active import source by id and reports the result', function () {
    CurrencyRate::factory()->create(['from_currency' => 'USD', 'to_currency' => 'INR', 'rate_bps' => 830000, 'effective_from' => now()->subDay()]);

    $path = tempnam(sys_get_temp_dir(), 'import_cmd_');
    file_put_contents($path, "title,item_id,cost\nWidget,SKU-1,10.00\n");

    $source = ImportSource::factory()->create([
        'driver' => 'csv',
        'is_active' => true,
        'config' => ['path' => $path, 'field_mapping' => ['name' => 'title', 'sku' => 'item_id', 'price' => 'cost']],
    ]);

    $this->artisan('import:run', ['source' => $source->id])->assertSuccessful();

    expect(ImportBatch::where('import_source_id', $source->id)->first()->status)->toBe(ImportBatchStatus::Completed);
});

test('an inactive source fails fast', function () {
    $source = ImportSource::factory()->create(['is_active' => false]);

    $this->artisan('import:run', ['source' => $source->id])->assertFailed();
});

test('an unknown source fails', function () {
    $this->artisan('import:run', ['source' => '999999'])->assertFailed();
});
