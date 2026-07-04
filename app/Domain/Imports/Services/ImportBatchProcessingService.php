<?php

namespace App\Domain\Imports\Services;

use App\Domain\Imports\Contracts\NormalizedRow;
use App\Domain\Imports\Contracts\ProductImportSourceDriver;
use App\Domain\Imports\Contracts\TextRewriter;
use App\Domain\Imports\Drivers\ImportSourceDriverRegistry;
use App\Domain\Notifications\Services\NotificationDispatchService;
use App\Enums\ImportBatchStatus;
use App\Enums\ImportStagingStatus;
use App\Enums\NotificationChannel;
use App\Models\ImportBatch;
use App\Models\ImportSource;
use App\Models\ImportStaging;
use App\Support\StoreSettings;
use Throwable;

class ImportBatchProcessingService
{
    public function __construct(
        private readonly ImportSourceDriverRegistry $registry,
        private readonly PriceRuleCalculator $priceCalculator,
        private readonly DuplicateDetector $duplicates,
        private readonly TextRewriter $rewriter,
        private readonly NotificationDispatchService $notifications,
        private readonly StoreSettings $settings,
    ) {}

    public function run(ImportSource $source, ?int $actorId = null): ImportBatch
    {
        $batch = ImportBatch::create([
            'import_source_id' => $source->id,
            'status' => ImportBatchStatus::Processing,
            'started_at' => now(),
            'actor_id' => $actorId,
        ]);

        $driver = $this->registry->driverFor($source);
        $total = 0;
        $staged = 0;

        try {
            foreach ($driver->fetch($source) as $rawRow) {
                $total++;
                $this->stageRow($batch, $source, $driver, $rawRow);
                $staged++;
            }

            $batch->update([
                'status' => ImportBatchStatus::Completed,
                'total_rows' => $total,
                'staged_count' => $staged,
                'finished_at' => now(),
            ]);
        } catch (Throwable $e) {
            $batch->update([
                'status' => ImportBatchStatus::Failed,
                'total_rows' => $total,
                'staged_count' => $staged,
                'error' => $e->getMessage(),
                'finished_at' => now(),
            ]);

            $this->notifications->dispatch(
                NotificationChannel::Mail,
                $batch,
                'admin_import_failure',
                ['to' => $this->settings->adminAlertEmail(), 'import_source_id' => $source->id, 'error' => $e->getMessage()]
            );
        }

        return $batch->fresh();
    }

    private function stageRow(ImportBatch $batch, ImportSource $source, ProductImportSourceDriver $driver, array $rawRow): void
    {
        $normalized = $driver->normalize($rawRow, $source);
        $errors = $this->validate($normalized);
        $duplicate = $errors === [] ? $this->duplicates->findDuplicate($normalized) : null;

        $price = ($errors === [] && filled($normalized->sourcePrice))
            ? $this->priceCalculator->calculate($normalized->sourcePrice, $source)
            : null;

        $description = ($source->rewrite_descriptions && $normalized->description !== null)
            ? $this->rewriter->rewrite($normalized->description)
            : $normalized->description;

        ImportStaging::create([
            'import_batch_id' => $batch->id,
            'import_source_id' => $source->id,
            'source_url' => $normalized->sourceUrl,
            'source_sku' => $normalized->sku,
            'raw_payload' => $rawRow,
            'normalized' => [...$normalized->toArray(), 'description' => $description],
            'validation_errors' => $errors === [] ? null : $errors,
            'status' => $duplicate !== null ? ImportStagingStatus::Duplicate : ImportStagingStatus::Pending,
            'duplicate_of_product_id' => $duplicate?->id,
            'dedupe_key' => $this->duplicates->dedupeKey($source, $normalized),
            'computed_price_paise' => $price,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function validate(NormalizedRow $row): array
    {
        $errors = [];

        if (blank($row->name)) {
            $errors['name'] = 'Name is required.';
        }

        if (blank($row->sku)) {
            $errors['sku'] = 'SKU is required.';
        }

        if (blank($row->sourcePrice)) {
            $errors['price'] = 'Price is required.';
        }

        return $errors;
    }
}
