<?php

namespace App\Models;

use App\Enums\MenuItemLinkType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'link_type' => MenuItemLinkType::class,
        ];
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * `link_target` means something different per `link_type`: a raw URL,
     * or a slug to resolve against the matching storefront route.
     */
    public function resolvedUrl(): string
    {
        return match ($this->link_type) {
            MenuItemLinkType::Url => $this->link_target,
            MenuItemLinkType::Category => route('category.show', ['category' => $this->link_target]),
            MenuItemLinkType::Page => route('pages.show', ['page' => $this->link_target]),
            MenuItemLinkType::Product => route('product.show', ['product' => $this->link_target]),
        };
    }
}
