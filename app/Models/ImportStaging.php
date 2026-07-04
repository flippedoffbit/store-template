<?php

namespace App\Models;

use App\Enums\ImportStagingStatus;
use App\Support\MoneyCast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportStaging extends Model
{
    use HasFactory;

    /**
     * Eloquent's default pluralization would guess "import_stagings" — the
     * migration names the table "import_staging" (singular).
     */
    protected $table = 'import_staging';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'raw_payload' => 'array',
            'normalized' => 'array',
            'validation_errors' => 'array',
            'status' => ImportStagingStatus::class,
            'computed_price_paise' => MoneyCast::class,
        ];
    }

    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class);
    }

    public function importSource(): BelongsTo
    {
        return $this->belongsTo(ImportSource::class);
    }

    public function duplicateOfProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'duplicate_of_product_id');
    }

    public function importedProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'imported_product_id');
    }

    public function editedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edited_by');
    }
}
