<?php

use App\Domain\Imports\Services\ImportApprovalService;
use App\Enums\ImportStagingStatus;
use App\Jobs\DownloadProductImageJob;
use App\Models\ImportBatch;
use App\Models\ImportStaging;
use App\Models\InventoryItem;
use App\Models\User;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

test('approve creates a product, variant, inventory item and dispatches image jobs', function () {
    Queue::fake();

    $batch = ImportBatch::factory()->create(['approved_count' => 0]);
    $staging = ImportStaging::factory()->create([
        'import_batch_id' => $batch->id,
        'status' => ImportStagingStatus::Pending,
        'computed_price_paise' => Money::ofRupees('913.00'),
        'normalized' => [
            'name' => 'Widget',
            'description' => 'A nice widget',
            'sku' => 'SKU-1',
            'source_price' => '10.00',
            'source_currency' => 'USD',
            'image_urls' => ['https://example.test/a.jpg', 'https://example.test/b.jpg'],
            'attributes' => [],
            'source_url' => 'https://example.test/product/1',
        ],
    ]);

    $product = app(ImportApprovalService::class)->approve($staging);

    expect($product->name)->toBe('Widget')
        ->and($product->sku)->toBe('SKU-1')
        ->and($product->status->value)->toBe('draft')
        ->and($product->variants()->count())->toBe(1)
        ->and(InventoryItem::where('product_variant_id', $product->default_variant_id)->exists())->toBeTrue();

    $staging->refresh();
    $batch->refresh();

    expect($staging->status)->toBe(ImportStagingStatus::Imported)
        ->and($staging->imported_product_id)->toBe($product->id)
        ->and($batch->approved_count)->toBe(1);

    Queue::assertPushed(DownloadProductImageJob::class, 2);
    Queue::assertPushed(
        DownloadProductImageJob::class,
        fn ($job) => $job->productId === $product->id && $job->isPrimary === true && $job->url === 'https://example.test/a.jpg'
    );
});

test('approving an already-imported row aborts', function () {
    $staging = ImportStaging::factory()->create(['status' => ImportStagingStatus::Imported]);

    app(ImportApprovalService::class)->approve($staging);
})->throws(HttpException::class);

test('reject sets the row rejected and increments the batch counter', function () {
    $batch = ImportBatch::factory()->create(['rejected_count' => 0]);
    $staging = ImportStaging::factory()->create(['import_batch_id' => $batch->id, 'status' => ImportStagingStatus::Pending]);

    app(ImportApprovalService::class)->reject($staging);

    expect($staging->fresh()->status)->toBe(ImportStagingStatus::Rejected)
        ->and($batch->fresh()->rejected_count)->toBe(1);
});

test('updateNormalized merges edits and records the editor', function () {
    $editor = User::factory()->create();
    $staging = ImportStaging::factory()->create(['normalized' => ['name' => 'Old name', 'sku' => 'SKU-1']]);

    app(ImportApprovalService::class)->updateNormalized($staging, ['name' => 'New name'], editorId: $editor->id);

    $fresh = $staging->fresh();

    expect($fresh->normalized['name'])->toBe('New name')
        ->and($fresh->normalized['sku'])->toBe('SKU-1')
        ->and($fresh->edited_by)->toBe($editor->id);
});
