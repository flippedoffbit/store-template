<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class Category extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function hsnCode(): BelongsTo
    {
        return $this->belongsTo(HsnCode::class);
    }

    public function taxClass(): BelongsTo
    {
        return $this->belongsTo(TaxClass::class);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_category');
    }

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'post_category');
    }

    public function descendants(): Collection
    {
        // Nested-set bounds are only populated once rebuildTree() has run; a
        // freshly created (or never-rebuilt) category has none, so it simply
        // has no known descendants.
        if ($this->_lft === null || $this->_rgt === null) {
            return new Collection;
        }

        return static::query()
            ->where('_lft', '>', $this->_lft)
            ->where('_rgt', '<', $this->_rgt)
            ->orderBy('_lft')
            ->get();
    }

    /**
     * Recompute _lft/_rgt/depth for the whole tree from parent_id relationships
     * (the standard nested-set numbering algorithm). Call after bulk changes
     * to parent_id — this is not run automatically on save.
     */
    public static function rebuildTree(): void
    {
        $counter = 1;
        $roots = static::query()->whereNull('parent_id')->orderBy('sort_order')->get();

        foreach ($roots as $root) {
            $counter = $root->assignNestedSetBounds($counter, 0);
        }
    }

    private function assignNestedSetBounds(int $left, int $depth): int
    {
        $right = $left + 1;

        foreach ($this->children()->orderBy('sort_order')->get() as $child) {
            $right = $child->assignNestedSetBounds($right, $depth + 1);
        }

        $this->forceFill(['_lft' => $left, '_rgt' => $right, 'depth' => $depth])->save();

        return $right + 1;
    }
}
