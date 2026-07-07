<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
        ];
    }

    public function imageable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Public URL for this asset on its own disk — the single place views
     * resolve `Storage::disk($disk)->url($path)` instead of inlining it.
     */
    public function url(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }
}
