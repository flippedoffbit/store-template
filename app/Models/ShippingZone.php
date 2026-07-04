<?php

namespace App\Models;

use App\Enums\ShippingStrategy;
use App\Enums\ShippingZoneType;
use App\Support\MoneyCast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShippingZone extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => ShippingZoneType::class,
            'strategy' => ShippingStrategy::class,
            'is_active' => 'boolean',
            'free_shipping_threshold_paise' => MoneyCast::class,
        ];
    }

    public function pincodes(): HasMany
    {
        return $this->hasMany(ShippingZonePincode::class);
    }

    public function rates(): HasMany
    {
        return $this->hasMany(ShippingRate::class);
    }

    public function deliverySlots(): HasMany
    {
        return $this->hasMany(DeliverySlot::class);
    }
}
