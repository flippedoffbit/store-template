<?php

use App\Domain\Imports\Drivers\ScraperApiImportDriver;
use App\Models\ImportSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('fetch pulls rows from the configured scraper endpoint with query params', function () {
    Http::fake([
        'scraper.example.test/*' => Http::response([
            ['title' => 'Widget', 'item_id' => 'SKU-1', 'cost' => '9.99'],
        ]),
    ]);

    $source = ImportSource::factory()->create([
        'driver' => 'scraper_api',
        'config' => [
            'scraper_endpoint' => 'https://scraper.example.test/run',
            'query' => ['store' => 'temu'],
            'field_mapping' => ['name' => 'title', 'sku' => 'item_id', 'price' => 'cost'],
        ],
    ]);

    $rows = iterator_to_array((new ScraperApiImportDriver)->fetch($source));

    expect($rows)->toHaveCount(1);

    Http::assertSent(fn ($request) => $request->url() === 'https://scraper.example.test/run?store=temu');
});
