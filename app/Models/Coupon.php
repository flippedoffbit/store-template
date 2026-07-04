<?php

namespace App\Models;

use App\Enums\CouponAppliesTo;
use App\Enums\CouponType;
use App\Support\MoneyCast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Coupon extends Model
{
    use HasFactory, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnlyDirty();
    }

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'applies_to' => CouponAppliesTo::class,
            // `value` is intentionally uncast: bps for percentage coupons, paise for fixed —
            // interpreted contextually by the matching DiscountStrategy.
            'min_cart_subtotal_paise' => MoneyCast::class,
            'max_discount_paise' => MoneyCast::class,
            'is_stackable' => 'boolean',
            'is_individual_use' => 'boolean',
            'exclude_sale_items' => 'boolean',
            'first_order_only' => 'boolean',
            'email_restrictions' => 'array',
            'bogo_config' => 'array',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function targets(): HasMany
    {
        return $this->hasMany(CouponTarget::class);
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }
}
