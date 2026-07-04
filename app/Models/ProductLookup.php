<?php

namespace App\Models;

use App\Support\MoneyCast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductLookup extends Model
{
    use HasFactory;

    /**
     * Eloquent's default pluralization would guess "product_lookups" — the
     * migration names the table "product_lookup" (singular).
     */
    protected $table = 'product_lookup';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'net_revenue_paise' => MoneyCast::class,
        ];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }
}
