<?php

namespace App\Domain\Downloads\Services;

use App\Models\DownloadableFile;
use App\Models\DownloadPermission;
use App\Models\Order;
use Illuminate\Support\Str;

class DownloadPermissionService
{
    /**
     * Idempotent: safe to call more than once for the same order (e.g. a
     * webhook redelivery) — an order item/file pair is only ever granted once.
     */
    public function grantForOrder(Order $order): void
    {
        foreach ($order->items as $item) {
            if ($item->product_variant_id === null) {
                continue;
            }

            $files = DownloadableFile::query()
                ->where('product_id', $item->product_id)
                ->where(function ($query) use ($item) {
                    $query->whereNull('product_variant_id')->orWhere('product_variant_id', $item->product_variant_id);
                })
                ->get();

            foreach ($files as $file) {
                $alreadyGranted = DownloadPermission::query()
                    ->where('order_item_id', $item->id)
                    ->where('downloadable_file_id', $file->id)
                    ->exists();

                if ($alreadyGranted) {
                    continue;
                }

                DownloadPermission::create([
                    'order_id' => $order->id,
                    'order_item_id' => $item->id,
                    'user_id' => $order->user_id,
                    'downloadable_file_id' => $file->id,
                    'access_token' => Str::random(48),
                    'downloads_remaining' => $file->download_limit,
                    'download_count' => 0,
                    'expires_at' => $file->expiry_days !== null ? now()->addDays($file->expiry_days) : null,
                    'granted_at' => now(),
                ]);
            }
        }
    }
}
