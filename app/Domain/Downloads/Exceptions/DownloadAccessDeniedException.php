<?php

namespace App\Domain\Downloads\Exceptions;

use App\Models\DownloadPermission;
use RuntimeException;

class DownloadAccessDeniedException extends RuntimeException
{
    public static function revoked(DownloadPermission $permission): self
    {
        return new self("Download permission #{$permission->id} has been revoked.");
    }

    public static function expired(DownloadPermission $permission): self
    {
        return new self("Download permission #{$permission->id} has expired.");
    }

    public static function limitReached(DownloadPermission $permission): self
    {
        return new self("Download permission #{$permission->id} has no downloads remaining.");
    }
}
