<?php

namespace App\Domain\Imports\Drivers;

use App\Domain\Imports\Contracts\TextRewriter;

/**
 * Pluggable point for a future real rewriter (LLM/rules-based). For now
 * descriptions pass through unchanged.
 */
class NullTextRewriter implements TextRewriter
{
    public function rewrite(string $description): string
    {
        return $description;
    }
}
