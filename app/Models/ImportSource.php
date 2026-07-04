<?php

namespace App\Models;

use App\Enums\ImportDriver;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportSource extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'driver' => ImportDriver::class,
            'config' => 'array',
            'price_rule' => 'array',
            'rewrite_descriptions' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function batches(): HasMany
    {
        return $this->hasMany(ImportBatch::class);
    }
}
