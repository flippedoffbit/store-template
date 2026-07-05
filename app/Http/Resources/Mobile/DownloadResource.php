<?php

namespace App\Http\Resources\Mobile;

use App\Models\DownloadPermission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DownloadPermission
 */
class DownloadResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'ulid' => $this->ulid,
            'file_name' => $this->downloadableFile?->name,
            'downloads_remaining' => $this->downloads_remaining,
            'download_count' => (int) $this->download_count,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'revoked' => $this->revoked_at !== null,
            'download_url' => route('downloads.show', $this->access_token),
        ];
    }
}
