<?php

namespace App\Http\Controllers;

use App\Domain\Downloads\Exceptions\DownloadAccessDeniedException;
use App\Domain\Downloads\Services\DownloadAccessService;
use App\Models\DownloadPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadController extends Controller
{
    public function __construct(private readonly DownloadAccessService $accessService) {}

    public function __invoke(Request $request, string $accessToken): BinaryFileResponse|StreamedResponse
    {
        $permission = DownloadPermission::query()
            ->where('access_token', $accessToken)
            ->with('downloadableFile')
            ->firstOrFail();

        try {
            $this->accessService->assertAccessible($permission);
            $this->accessService->recordDownload($permission, $request->ip(), $request->userAgent());
        } catch (DownloadAccessDeniedException $e) {
            abort(403, $e->getMessage());
        }

        $file = $permission->downloadableFile;

        return Storage::disk($file->disk)->download($file->path, $file->name);
    }
}
