<?php

use App\Domain\Imports\Drivers\JsonImportDriver;
use App\Models\ImportSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('fetch pulls rows from the configured endpoint', function () {
    Http::fake([
        'api.example.test/products' => Http::response([
            ['title' => 'Widget', 'item_id' => 'SKU-1', 'cost' => '9.99'],
        ]),
    ]);

    $source = ImportSource::factory()->create([
        'driver' => 'json',
        'config' => [
            'endpoint' => 'https://api.example.test/products',
            'field_mapping' => ['name' => 'title', 'sku' => 'item_id', 'price' => 'cost'],
        ],
    ]);

    $rows = iterator_to_array((new JsonImportDriver)->fetch($source));

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['title'])->toBe('Widget');
});

test('fetch sends the configured bearer token', function () {
    Http::fake(['api.example.test/products' => Http::response([])]);

    $source = ImportSource::factory()->create([
        'driver' => 'json',
        'config' => ['endpoint' => 'https://api.example.test/products', 'auth' => ['bearer_token' => 'secret-token']],
    ]);

    iterator_to_array((new JsonImportDriver)->fetch($source));

    Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer secret-token'));
});

test('fetch reads a local json file when path is configured instead of an endpoint', function () {
    $path = tempnam(sys_get_temp_dir(), 'import_json_');
    file_put_contents($path, json_encode([['title' => 'Widget', 'item_id' => 'SKU-1', 'cost' => '9.99']]));

    $source = ImportSource::factory()->create([
        'driver' => 'json',
        'config' => ['path' => $path],
    ]);

    $rows = iterator_to_array((new JsonImportDriver)->fetch($source));

    expect($rows)->toHaveCount(1);

    unlink($path);
});
