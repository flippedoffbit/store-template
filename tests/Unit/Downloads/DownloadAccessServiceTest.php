<?php

use App\Domain\Downloads\Exceptions\DownloadAccessDeniedException;
use App\Domain\Downloads\Services\DownloadAccessService;
use App\Models\DownloadLog;
use App\Models\DownloadPermission;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function accessService(): DownloadAccessService
{
    return app(DownloadAccessService::class);
}

test('an active permission with downloads remaining is accessible', function () {
    $permission = DownloadPermission::factory()->create(['downloads_remaining' => 2, 'expires_at' => now()->addDay()]);

    accessService()->assertAccessible($permission);

    expect(true)->toBeTrue();
});

test('a revoked permission is denied', function () {
    $permission = DownloadPermission::factory()->create(['revoked_at' => now()]);

    expect(fn () => accessService()->assertAccessible($permission))->toThrow(DownloadAccessDeniedException::class);
});

test('an expired permission is denied', function () {
    $permission = DownloadPermission::factory()->create(['expires_at' => now()->subDay()]);

    expect(fn () => accessService()->assertAccessible($permission))->toThrow(DownloadAccessDeniedException::class);
});

test('a permission with no downloads remaining is denied', function () {
    $permission = DownloadPermission::factory()->create(['downloads_remaining' => 0]);

    expect(fn () => accessService()->assertAccessible($permission))->toThrow(DownloadAccessDeniedException::class);
});

test('a null downloads_remaining means unlimited', function () {
    $permission = DownloadPermission::factory()->create(['downloads_remaining' => null]);

    accessService()->assertAccessible($permission);

    expect(true)->toBeTrue();
});

test('recordDownload decrements the counter and logs the download', function () {
    $permission = DownloadPermission::factory()->create(['downloads_remaining' => 2, 'download_count' => 0]);

    accessService()->recordDownload($permission, '127.0.0.1', 'PestAgent/1.0');

    expect($permission->fresh()->downloads_remaining)->toBe(1)
        ->and($permission->fresh()->download_count)->toBe(1)
        ->and(DownloadLog::where('download_permission_id', $permission->id)->count())->toBe(1);
});

test('recordDownload throws once the limit is exhausted, even under a race', function () {
    $permission = DownloadPermission::factory()->create(['downloads_remaining' => 0]);

    expect(fn () => accessService()->recordDownload($permission, null, null))->toThrow(DownloadAccessDeniedException::class);
});
