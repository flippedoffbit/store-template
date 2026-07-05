<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\DownloadResource;
use App\Models\DownloadPermission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Lists the authenticated user's digital-download entitlements. Each entry
 * carries a signed-web `download_url` (the existing downloads.show route) that
 * streams the file — the API never streams binaries itself.
 */
class DownloadController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $permissions = DownloadPermission::query()
            ->where('user_id', $request->user()->id)
            ->with('downloadableFile')
            ->latest('granted_at')
            ->get();

        return DownloadResource::collection($permissions);
    }
}
