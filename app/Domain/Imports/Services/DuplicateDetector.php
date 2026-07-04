<?php

namespace App\Domain\Imports\Services;

use App\Domain\Imports\Contracts\NormalizedRow;
use App\Models\ImportSource;
use App\Models\Product;

class DuplicateDetector
{
    public function findDuplicate(NormalizedRow $row): ?Product
    {
        if ($row->sku === null) {
            return null;
        }

        return Product::query()->where('sku', $row->sku)->first();
    }

    public function dedupeKey(ImportSource $source, NormalizedRow $row): string
    {
        return hash('sha256', $source->id.'|'.($row->sku ?? '').'|'.($row->sourceUrl ?? ''));
    }
}
