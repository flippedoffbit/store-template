<?php

namespace App\Models;

use App\Support\MoneyCast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'unit_price_paise' => MoneyCast::class,
            'line_subtotal_paise' => MoneyCast::class,
            'discount_paise' => MoneyCast::class,
            'tax_paise' => MoneyCast::class,
            'cgst_paise' => MoneyCast::class,
            'sgst_paise' => MoneyCast::class,
            'igst_paise' => MoneyCast::class,
            'line_total_paise' => MoneyCast::class,
            'attributes_snapshot' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function refundItems(): HasMany
    {
        return $this->hasMany(OrderRefundItem::class);
    }
}
