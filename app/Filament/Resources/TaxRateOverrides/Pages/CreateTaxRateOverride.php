<?php

namespace App\Filament\Resources\TaxRateOverrides\Pages;

use App\Filament\Resources\TaxRateOverrides\TaxRateOverrideResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTaxRateOverride extends CreateRecord
{
    protected static string $resource = TaxRateOverrideResource::class;
}
