<?php

namespace App\Domain\Downloads\Services;

use App\Domain\Downloads\Exceptions\DownloadAccessDeniedException;
use App\Models\DownloadLog;
use App\Models\DownloadPermission;
use Illuminate\Support\Facades\DB;

class DownloadAccessService
{
    public function assertAccessible(DownloadPermission $permission): void
    {
        if ($permission->revoked_at !== null) {
            throw DownloadAccessDeniedException::revoked($permission);
        }

        if ($permission->expires_at !== null && $permission->expires_at->isPast()) {
            throw DownloadAccessDeniedException::expired($permission);
        }

        if ($permission->downloads_remaining !== null && $permission->downloads_remaining <= 0) {
            throw DownloadAccessDeniedException::limitReached($permission);
        }
    }

    /**
     * Re-checks the download limit under a row lock — assertAccessible() alone
     * would let two concurrent requests both pass on the last remaining download.
     */
    public function recordDownload(DownloadPermission $permission, ?string $ip, ?string $userAgent): void
    {
        DB::transaction(function () use ($permission, $ip, $userAgent) {
            $locked = DownloadPermission::query()->lockForUpdate()->findOrFail($permission->id);

            if ($locked->downloads_remaining !== null && $locked->downloads_remaining <= 0) {
                throw DownloadAccessDeniedException::limitReached($locked);
            }

            if ($locked->downloads_remaining !== null) {
                $locked->downloads_remaining--;
            }

            $locked->download_count++;
            $locked->save();

            DownloadLog::create([
                'download_permission_id' => $locked->id,
                'ip' => $ip,
                'user_agent' => $userAgent,
                'downloaded_at' => now(),
            ]);
        });
    }
}
