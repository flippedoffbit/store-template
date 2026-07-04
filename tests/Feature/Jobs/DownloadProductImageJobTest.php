<?php

use App\Jobs\DownloadProductImageJob;
use App\Models\Media;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
});

test('downloads a valid image and creates a media row', function () {
    Http::fake(['example.test/*' => Http::response(str_repeat('a', 100), 200, ['Content-Type' => 'image/jpeg'])]);

    $product = Product::factory()->create();

    (new DownloadProductImageJob($product->id, 'https://example.test/a.jpg', true))->handle();

    $media = Media::where('imageable_id', $product->id)->where('imageable_type', Product::class)->first();

    expect($media)->not->toBeNull()
        ->and($media->is_primary)->toBeTrue()
        ->and($media->source_url)->toBe('https://example.test/a.jpg')
        ->and(Storage::disk('public')->exists($media->path))->toBeTrue();
});

test('a non-image content type is not downloaded', function () {
    Http::fake(['example.test/*' => Http::response('<html></html>', 200, ['Content-Type' => 'text/html'])]);

    $product = Product::factory()->create();

    (new DownloadProductImageJob($product->id, 'https://example.test/a.html'))->handle();

    expect(Media::where('imageable_id', $product->id)->exists())->toBeFalse();
});

test('an oversized response is not downloaded', function () {
    Http::fake(['example.test/*' => Http::response(str_repeat('a', 9 * 1024 * 1024), 200, ['Content-Type' => 'image/jpeg'])]);

    $product = Product::factory()->create();

    (new DownloadProductImageJob($product->id, 'https://example.test/big.jpg'))->handle();

    expect(Media::where('imageable_id', $product->id)->exists())->toBeFalse();
});

test('a non-http scheme is rejected', function () {
    $product = Product::factory()->create();

    (new DownloadProductImageJob($product->id, 'file:///etc/passwd'))->handle();

    expect(Media::where('imageable_id', $product->id)->exists())->toBeFalse();
});

test('a duplicate url for the same product is not re-downloaded', function () {
    Http::fake(['example.test/*' => Http::response(str_repeat('a', 100), 200, ['Content-Type' => 'image/jpeg'])]);

    $product = Product::factory()->create();
    Media::factory()->create([
        'imageable_type' => Product::class,
        'imageable_id' => $product->id,
        'source_url' => 'https://example.test/a.jpg',
    ]);

    (new DownloadProductImageJob($product->id, 'https://example.test/a.jpg'))->handle();

    expect(Media::where('imageable_id', $product->id)->count())->toBe(1);
});

test('a deleted product is a no-op', function () {
    (new DownloadProductImageJob(999999, 'https://example.test/a.jpg'))->handle();

    expect(Media::count())->toBe(0);
});
