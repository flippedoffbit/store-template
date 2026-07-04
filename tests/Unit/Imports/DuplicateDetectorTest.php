<?php

use App\Domain\Imports\Contracts\NormalizedRow;
use App\Domain\Imports\Services\DuplicateDetector;
use App\Models\ImportSource;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeNormalizedRow(?string $sku, ?string $sourceUrl = null): NormalizedRow
{
    return new NormalizedRow(
        name: 'Widget',
        description: null,
        sku: $sku,
        sourcePrice: '9.99',
        sourceCurrency: 'USD',
        sourceUrl: $sourceUrl,
    );
}

test('finds an existing product by matching sku', function () {
    $product = Product::factory()->create(['sku' => 'SKU-1']);

    $found = (new DuplicateDetector)->findDuplicate(makeNormalizedRow('SKU-1'));

    expect($found?->id)->toBe($product->id);
});

test('returns null when no product matches the sku', function () {
    $found = (new DuplicateDetector)->findDuplicate(makeNormalizedRow('SKU-NONE'));

    expect($found)->toBeNull();
});

test('returns null when the row has no sku', function () {
    $found = (new DuplicateDetector)->findDuplicate(makeNormalizedRow(null));

    expect($found)->toBeNull();
});

test('dedupe key is stable for the same source/sku/url and differs otherwise', function () {
    $source = ImportSource::factory()->create();
    $detector = new DuplicateDetector;

    $keyA = $detector->dedupeKey($source, makeNormalizedRow('SKU-1', 'https://x.test/1'));
    $keyB = $detector->dedupeKey($source, makeNormalizedRow('SKU-1', 'https://x.test/1'));
    $keyC = $detector->dedupeKey($source, makeNormalizedRow('SKU-2', 'https://x.test/1'));

    expect($keyA)->toBe($keyB)->and($keyA)->not->toBe($keyC);
});
