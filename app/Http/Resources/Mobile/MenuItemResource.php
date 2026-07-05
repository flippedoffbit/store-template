<?php

namespace App\Http\Resources\Mobile;

use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A single navigation entry. `resolved_url` is the ready-to-follow URL the
 * MenuItem resolves to for its link type (raw url / category / page /
 * product), mirroring MenuItem::resolvedUrl(). Children are nested.
 *
 * @mixin MenuItem
 */
class MenuItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'link_type' => $this->link_type->value,
            'link_target' => $this->link_target,
            'resolved_url' => $this->resolvedUrl(),
            'sort_order' => $this->sort_order,
            'children' => MenuItemResource::collection($this->whenLoaded('children')),
        ];
    }
}
