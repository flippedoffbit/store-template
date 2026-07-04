<?php

namespace App\Filament\Resources\TaxRateOverrides\Pages;

use App\Filament\Resources\TaxRateOverrides\TaxRateOverrideResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTaxRateOverride extends EditRecord
{
    protected static string $resource = TaxRateOverrideResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
