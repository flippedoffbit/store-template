<?php

namespace App\Console\Commands;

use App\Domain\Imports\Services\ImportBatchProcessingService;
use App\Enums\ImportBatchStatus;
use App\Models\ImportSource;
use Illuminate\Console\Command;

class RunProductImport extends Command
{
    protected $signature = 'import:run {source : ImportSource id or name}';

    protected $description = 'Fetch and stage rows from an import source. No products are created until staging rows are approved in the admin.';

    public function handle(ImportBatchProcessingService $service): int
    {
        $identifier = $this->argument('source');

        $source = is_numeric($identifier)
            ? ImportSource::find($identifier)
            : ImportSource::where('name', $identifier)->first();

        if ($source === null) {
            $this->error("Import source \"{$identifier}\" not found.");

            return self::FAILURE;
        }

        if (! $source->is_active) {
            $this->error("Import source \"{$source->name}\" is inactive.");

            return self::FAILURE;
        }

        $batch = $service->run($source);

        $this->info("Batch #{$batch->id}: {$batch->status->value}, {$batch->staged_count} staged.");

        return $batch->status === ImportBatchStatus::Failed ? self::FAILURE : self::SUCCESS;
    }
}
