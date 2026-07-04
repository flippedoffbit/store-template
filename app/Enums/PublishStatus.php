<?php

namespace App\Enums;

/**
 * Shared draft/published lifecycle for pages and posts.
 */
enum PublishStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
}
