<?php

namespace App\Models;

use App\Enums\OrderCreatedVia;
use App\Enums\OrderStatus;
use App\Support\MoneyCast;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Order extends Model
{
    use HasFactory, HasUlids, LogsActivity, SoftDeletes;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnlyDirty();
    }

    protected $guarded = [];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'created_via' => OrderCreatedVia::class,
            'items_subtotal_paise' => MoneyCast::class,
            'discount_total_paise' => MoneyCast::class,
            'shipping_total_paise' => MoneyCast::class,
            'tax_total_paise' => MoneyCast::class,
            'fee_total_paise' => MoneyCast::class,
            'grand_total_paise' => MoneyCast::class,
            'paid_total_paise' => MoneyCast::class,
            'refunded_total_paise' => MoneyCast::class,
            'is_editable' => 'boolean',
            'placed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function parentOrder(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_order_id');
    }

    public function pickupLocation(): BelongsTo
    {
        return $this->belongsTo(PickupLocation::class);
    }

    public function deliverySlot(): BelongsTo
    {
        return $this->belongsTo(DeliverySlot::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(OrderAddress::class);
    }

    public function fees(): HasMany
    {
        return $this->hasMany(OrderFee::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(OrderNote::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /**
     * An order is paid once any of its payment attempts reaches `paid` —
     * it can have several attempts (retries, partials) that never succeed.
     */
    public function isPaid(): bool
    {
        return $this->payments()->where('state', 'paid')->exists();
    }
}
