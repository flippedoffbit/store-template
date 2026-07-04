<?php

namespace App\Filament\Resources\TaxRateOverrides\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class TaxRateOverrideForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('hsn_code_id')
                    ->relationship('hsnCode', 'code')
                    ->searchable()
                    ->required(),
                Select::make('tax_zone_id')
                    ->relationship('taxZone', 'name')
                    ->required(),
                TextInput::make('rate_bps')
                    ->required()
                    ->numeric()
                    ->helperText('Basis points, e.g. 1800 = 18%.'),
                DatePicker::make('effective_from')
                    ->required(),
            ]);
    }
}
