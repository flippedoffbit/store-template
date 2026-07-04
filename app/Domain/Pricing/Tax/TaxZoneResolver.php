<?php

namespace App\Domain\Pricing\Tax;

use App\Models\TaxZone;
use App\Support\StoreSettings;

class TaxZoneResolver
{
    public function __construct(private readonly StoreSettings $settings) {}

    public function resolveByStateCode(?string $stateCode): ?TaxZone
    {
        if ($stateCode === null) {
            return null;
        }

        return TaxZone::query()->where('state_code', $stateCode)->first();
    }

    public function homeZone(): ?TaxZone
    {
        return $this->resolveByStateCode($this->settings->homeStateCode());
    }

    public function isHomeState(?TaxZone $zone): bool
    {
        return $zone !== null && $zone->state_code === $this->settings->homeStateCode();
    }
}
