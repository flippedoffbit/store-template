<?php

namespace App\Http\Resources\Mobile;

use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A navigation menu with its top-level items (each carrying nested children).
 *
 * @mixin Menu
 */
class MenuResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'location' => $this->location->value,
            'items' => MenuItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
