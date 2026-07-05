<?php

namespace App\Http\Resources\Mobile;

use App\Models\Testimonial;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin Testimonial
 */
class TestimonialResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'author' => $this->author,
            'role' => $this->role,
            'body' => $this->body,
            'rating' => $this->rating !== null ? (int) $this->rating : null,
            'avatar_url' => $this->avatar_path ? Storage::url($this->avatar_path) : null,
        ];
    }
}
