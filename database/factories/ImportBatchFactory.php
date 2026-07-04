<?php

namespace Database\Factories;

use App\Enums\ImportBatchStatus;
use App\Models\ImportBatch;
use App\Models\ImportSource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImportBatch>
 */
class ImportBatchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'import_source_id' => ImportSource::factory(),
            'status' => ImportBatchStatus::Pending,
            'total_rows' => 0,
            'staged_count' => 0,
            'approved_count' => 0,
            'rejected_count' => 0,
        ];
    }
}
