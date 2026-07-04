<?php

namespace App\Jobs;

use App\Models\Media;
use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Downloads one imported product image to local storage rather than
 * hotlinking the source URL — retry-safe (no-ops if a Media row for this
 * product+URL already exists) and idempotent if the product was deleted in
 * the meantime.
 *
 * The scheme allowlist + content-type/size checks below are a basic
 * mitigation against an import source feeding in malicious URLs, not full
 * SSRF hardening (no DNS-rebinding or private-IP-range check) — worth
 * revisiting if imports ever run against untrusted third-party sources at
 * scale.
 */
class DownloadProductImageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private const MAX_BYTES = 8 * 1024 * 1024;

    private const EXTENSION_MAP = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    public function __construct(
        public readonly int $productId,
        public readonly string $url,
        public readonly bool $isPrimary = false,
    ) {}

    public function handle(): void
    {
        $product = Product::find($this->productId);

        if ($product === null) {
            return;
        }

        $alreadyDownloaded = Media::query()
            ->where('imageable_type', Product::class)
            ->where('imageable_id', $product->id)
            ->where('source_url', $this->url)
            ->exists();

        if ($alreadyDownloaded) {
            return;
        }

        $scheme = parse_url($this->url, PHP_URL_SCHEME);

        if (! in_array($scheme, ['http', 'https'], true)) {
            return;
        }

        $response = Http::timeout(10)->withOptions(['allow_redirects' => ['max' => 3]])->get($this->url);

        if (! $response->successful()) {
            return;
        }

        $contentType = strtok($response->header('Content-Type') ?? '', ';');
        $extension = self::EXTENSION_MAP[$contentType] ?? null;

        if ($extension === null) {
            return;
        }

        if (strlen($response->body()) > self::MAX_BYTES) {
            return;
        }

        $path = "products/{$product->ulid}/".Str::random(20).".{$extension}";
        Storage::disk('public')->put($path, $response->body());

        Media::create([
            'imageable_type' => Product::class,
            'imageable_id' => $product->id,
            'disk' => 'public',
            'path' => $path,
            'is_primary' => $this->isPrimary,
            'source_url' => $this->url,
        ]);
    }
}
