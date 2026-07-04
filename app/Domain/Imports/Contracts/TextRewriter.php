<?php

namespace App\Domain\Imports\Contracts;

interface TextRewriter
{
    public function rewrite(string $description): string;
}
