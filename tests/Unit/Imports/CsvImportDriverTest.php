<?php

use App\Domain\Imports\Drivers\CsvImportDriver;
use App\Models\ImportSource;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('fetch reads rows from the configured csv path', function () {
    $path = tempnam(sys_get_temp_dir(), 'import_csv_');
    file_put_contents($path, "title,item_id,cost\nWidget,SKU-1,9.99\nGadget,SKU-2,19.99\n");

    $source = ImportSource::factory()->create([
        'driver' => 'csv',
        'config' => ['path' => $path, 'field_mapping' => ['name' => 'title', 'sku' => 'item_id', 'price' => 'cost']],
    ]);

    $rows = iterator_to_array((new CsvImportDriver)->fetch($source));

    expect($rows)->toHaveCount(2)
        ->and($rows[0])->toBe(['title' => 'Widget', 'item_id' => 'SKU-1', 'cost' => '9.99']);

    unlink($path);
});

test('normalize maps raw fields via field_mapping', function () {
    $source = ImportSource::factory()->create([
        'driver' => 'csv',
        'source_currency' => 'USD',
        'config' => ['field_mapping' => ['name' => 'title', 'sku' => 'item_id', 'price' => 'cost']],
    ]);

    $row = (new CsvImportDriver)->normalize(['title' => 'Widget', 'item_id' => 'SKU-1', 'cost' => '9.99'], $source);

    expect($row->name)->toBe('Widget')
        ->and($row->sku)->toBe('SKU-1')
        ->and($row->sourcePrice)->toBe('9.99')
        ->and($row->sourceCurrency)->toBe('USD');
});

test('normalize falls back to the canonical field name when unmapped', function () {
    $source = ImportSource::factory()->create(['driver' => 'csv', 'config' => []]);

    $row = (new CsvImportDriver)->normalize(['name' => 'Widget', 'sku' => 'SKU-1', 'price' => '9.99'], $source);

    expect($row->name)->toBe('Widget')
        ->and($row->sku)->toBe('SKU-1');
});
