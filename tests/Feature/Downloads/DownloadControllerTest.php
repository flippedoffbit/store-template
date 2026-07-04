<?php

use App\Models\DownloadableFile;
use App\Models\DownloadLog;
use App\Models\DownloadPermission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('an unknown access token 404s', function () {
    $this->get('/downloads/does-not-exist')->assertNotFound();
});

test('a valid token streams the file and logs the download', function () {
    Storage::fake('local');
    $file = DownloadableFile::factory()->create(['disk' => 'local', 'path' => 'downloads/ebook.pdf', 'name' => 'ebook.pdf']);
    Storage::disk('local')->put($file->path, 'file contents');
    $permission = DownloadPermission::factory()->create(['downloadable_file_id' => $file->id, 'downloads_remaining' => 3]);

    $response = $this->get("/downloads/{$permission->access_token}");

    $response->assertOk();
    expect($permission->fresh()->downloads_remaining)->toBe(2)
        ->and($permission->fresh()->download_count)->toBe(1)
        ->and(DownloadLog::where('download_permission_id', $permission->id)->count())->toBe(1);
});

test('a revoked permission is rejected with 403', function () {
    $permission = DownloadPermission::factory()->create(['revoked_at' => now()]);

    $this->get("/downloads/{$permission->access_token}")->assertForbidden();
});

test('an expired permission is rejected with 403', function () {
    $permission = DownloadPermission::factory()->create(['expires_at' => now()->subDay()]);

    $this->get("/downloads/{$permission->access_token}")->assertForbidden();
});

test('an exhausted permission is rejected with 403', function () {
    $permission = DownloadPermission::factory()->create(['downloads_remaining' => 0]);

    $this->get("/downloads/{$permission->access_token}")->assertForbidden();
});
