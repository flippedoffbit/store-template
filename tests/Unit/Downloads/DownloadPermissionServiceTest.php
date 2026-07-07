<?php

use App\Domain\Downloads\Services\DownloadPermissionService;
use App\Models\DownloadableFile;
use App\Models\DownloadPermission;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function orderItemForDownload(Order $order, Product $product, ?ProductVariant $variant): OrderItem
{
    return OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_variant_id' => $variant?->id,
    ]);
}

test('a product-level file is granted to a purchased variant', function () {
    $product = Product::factory()->create();
    $variant = ProductVariant::factory()->create(['product_id' => $product->id]);
    $file = DownloadableFile::factory()->create([
        'product_id' => $product->id,
        'product_variant_id' => null,
        'download_limit' => 5,
        'expiry_days' => 30,
    ]);

    $order = Order::factory()->create();
    $item = orderItemForDownload($order, $product, $variant);

    app(DownloadPermissionService::class)->grantForOrder($order);

    $permission = DownloadPermission::query()->firstOrFail();

    expect($permission->order_item_id)->toBe($item->id)
        ->and($permission->downloadable_file_id)->toBe($file->id)
        ->and($permission->downloads_remaining)->toBe(5)
        ->and($permission->download_count)->toBe(0)
        ->and($permission->access_token)->toHaveLength(48)
        ->and($permission->expires_at)->not->toBeNull();
});

test('items without a variant are skipped', function () {
    $product = Product::factory()->create();
    DownloadableFile::factory()->create(['product_id' => $product->id, 'product_variant_id' => null]);

    $order = Order::factory()->create();
    orderItemForDownload($order, $product, null);

    app(DownloadPermissionService::class)->grantForOrder($order);

    expect(DownloadPermission::query()->count())->toBe(0);
});

test('a file scoped to a different variant is not granted', function () {
    $product = Product::factory()->create();
    $purchased = ProductVariant::factory()->create(['product_id' => $product->id]);
    $other = ProductVariant::factory()->create(['product_id' => $product->id]);
    DownloadableFile::factory()->create(['product_id' => $product->id, 'product_variant_id' => $other->id]);

    $order = Order::factory()->create();
    orderItemForDownload($order, $product, $purchased);

    app(DownloadPermissionService::class)->grantForOrder($order);

    expect(DownloadPermission::query()->count())->toBe(0);
});

test('granting twice is idempotent for the same order', function () {
    $product = Product::factory()->create();
    $variant = ProductVariant::factory()->create(['product_id' => $product->id]);
    DownloadableFile::factory()->create(['product_id' => $product->id, 'product_variant_id' => null]);

    $order = Order::factory()->create();
    orderItemForDownload($order, $product, $variant);

    $service = app(DownloadPermissionService::class);
    $service->grantForOrder($order);
    $service->grantForOrder($order->fresh());

    expect(DownloadPermission::query()->count())->toBe(1);
});

test('a file with no expiry produces a permission that never expires', function () {
    $product = Product::factory()->create();
    $variant = ProductVariant::factory()->create(['product_id' => $product->id]);
    DownloadableFile::factory()->create([
        'product_id' => $product->id,
        'product_variant_id' => null,
        'expiry_days' => null,
    ]);

    $order = Order::factory()->create();
    orderItemForDownload($order, $product, $variant);

    app(DownloadPermissionService::class)->grantForOrder($order);

    expect(DownloadPermission::query()->firstOrFail()->expires_at)->toBeNull();
});
