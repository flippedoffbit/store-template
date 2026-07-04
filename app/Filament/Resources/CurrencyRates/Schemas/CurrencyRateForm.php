<?php

namespace App\Filament\Resources\CurrencyRates\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CurrencyRateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('from_currency')
                    ->required(),
                TextInput::make('to_currency')
                    ->required(),
                TextInput::make('rate_bps')
                    ->label('Rate (bps)')
                    ->helperText('Basis points, e.g. 8300 = 0.83')
                    ->numeric()
                    ->required(),
                DatePicker::make('effective_from')
                    ->required(),
                Select::make('set_by')
                    ->relationship('setBy', 'name')
                    ->label('Set by'),
            ]);
    }
}
