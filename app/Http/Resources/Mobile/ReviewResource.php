<?php

namespace App\Http\Resources\Mobile;

use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * A product review. Author name falls back to "Anonymous" for reviews whose
 * user was deleted (or was never linked). Images resolve to absolute URLs
 * from their own disk.
 *
 * @mixin Review
 */
class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rating' => (int) $this->rating,
            'title' => $this->title,
            'body' => $this->body,
            'is_verified_purchase' => (bool) $this->is_verified_purchase,
            'helpful_count' => (int) $this->helpful_count,
            'author_name' => $this->whenLoaded('user', fn () => $this->user?->name ?? 'Anonymous', 'Anonymous'),
            'created_at' => $this->created_at?->toIso8601String(),
            'images' => $this->whenLoaded(
                'images',
                fn () => $this->images
                    ->map(fn ($image) => Storage::disk($image->disk)->url($image->path))
                    ->values(),
                [],
            ),
        ];
    }
}
