<?php

namespace App\Filament\Resources\TaxRateOverrides\Pages;

use App\Filament\Resources\TaxRateOverrides\TaxRateOverrideResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTaxRateOverrides extends ListRecords
{
    protected static string $resource = TaxRateOverrideResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
