<?php

namespace App\Http\Resources\Mobile;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin Category
 */
class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'parent_id' => $this->parent_id,
            'depth' => $this->depth,
            'sort_order' => $this->sort_order,
            'image_url' => $this->image_path ? Storage::url($this->image_path) : null,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'children' => CategoryResource::collection($this->whenLoaded('children')),
            'product_count' => $this->whenCounted('products'),
        ];
    }
}
