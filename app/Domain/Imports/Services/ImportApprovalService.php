<?php

namespace App\Domain\Imports\Services;

use App\Domain\Imports\Contracts\NormalizedRow;
use App\Enums\ImportStagingStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Jobs\DownloadProductImageJob;
use App\Models\ImportStaging;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Str;

class ImportApprovalService
{
    /**
     * Creates the Product/Variant/InventoryItem in Draft status — approving
     * staging means "this is a real product," not "publish it live"; an
     * admin still flips status separately.
     */
    public function approve(ImportStaging $staging): Product
    {
        abort_if($staging->status === ImportStagingStatus::Imported, 409, 'This row has already been imported.');

        $normalized = NormalizedRow::fromArray($staging->normalized);

        $product = Product::create([
            'product_type' => ProductType::Simple,
            'name' => $normalized->name,
            'slug' => $this->uniqueSlug($normalized->name),
            'sku' => $normalized->sku,
            'description' => $normalized->description,
            'status' => ProductStatus::Draft,
            'is_active' => true,
            'min_price_paise' => $staging->computed_price_paise,
            'max_price_paise' => $staging->computed_price_paise,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => $normalized->sku.'-1',
            'price_paise' => $staging->computed_price_paise,
            'is_active' => true,
        ]);

        $product->update(['default_variant_id' => $variant->id]);

        InventoryItem::create([
            'product_variant_id' => $variant->id,
            'on_hand' => 0,
        ]);

        foreach ($normalized->imageUrls as $index => $url) {
            DownloadProductImageJob::dispatch($product->id, $url, $index === 0);
        }

        $staging->update([
            'status' => ImportStagingStatus::Imported,
            'imported_product_id' => $product->id,
        ]);
        $staging->importBatch->increment('approved_count');

        return $product;
    }

    public function reject(ImportStaging $staging): void
    {
        $staging->update(['status' => ImportStagingStatus::Rejected]);
        $staging->importBatch->increment('rejected_count');
    }

    public function updateNormalized(ImportStaging $staging, array $edits, int $editorId): void
    {
        $staging->update([
            'normalized' => [...$staging->normalized, ...$edits],
            'edited_by' => $editorId,
        ]);
    }

    private function uniqueSlug(?string $name): string
    {
        $base = Str::slug($name ?? 'imported-product');
        $slug = $base;
        $suffix = 1;

        while (Product::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
