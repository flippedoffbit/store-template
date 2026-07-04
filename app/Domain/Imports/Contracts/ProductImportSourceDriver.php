<?php

namespace App\Domain\Imports\Contracts;

use App\Models\ImportSource;

interface ProductImportSourceDriver
{
    /**
     * Raw rows verbatim from the source, each JSON-serializable as-is for
     * storage in `import_staging.raw_payload`. I/O — reads a file or calls
     * an endpoint.
     *
     * @return iterable<array<string, mixed>>
     */
    public function fetch(ImportSource $source): iterable;

    /**
     * Pure mapping from a raw row to the canonical shape — no I/O, so it's
     * unit-testable independent of fetch().
     */
    public function normalize(array $rawRow, ImportSource $source): NormalizedRow;
}
