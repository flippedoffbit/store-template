<?php

namespace App\Domain\Pricing\Shipping;

use App\Enums\ShippingZoneType;
use App\Models\ShippingZone;
use App\Models\ShippingZonePincode;

class ShippingZoneResolver
{
    /**
     * Matches against fixed-width 6-digit pincode ranges (all Indian PINs are
     * 6 digits, so lexicographic string comparison equals numeric ordering).
     * A zone with no pincode rows at all is the catch-all fallback.
     */
    public function resolveByPincode(string $pincode): ?ShippingZone
    {
        $padded = str_pad($pincode, 6, '0', STR_PAD_LEFT);

        $match = ShippingZonePincode::query()
            ->where('pincode_start', '<=', $padded)
            ->where('pincode_end', '>=', $padded)
            ->whereHas('shippingZone', function ($query) {
                $query->where('is_active', true)->where('type', ShippingZoneType::Delivery);
            })
            ->orderByDesc('priority')
            ->first();

        if ($match !== null) {
            return $match->shippingZone;
        }

        return ShippingZone::query()
            ->where('is_active', true)
            ->where('type', ShippingZoneType::Delivery)
            ->whereDoesntHave('pincodes')
            ->orderBy('sort_order')
            ->first();
    }
}
