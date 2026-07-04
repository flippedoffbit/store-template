<?php

namespace App\Filament\Resources\Currencies\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CurrencyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->required()
                    ->unique(ignoreRecord: true),
                TextInput::make('symbol')
                    ->required(),
                TextInput::make('rate_to_base_bps')
                    ->label('Rate to base (bps)')
                    ->helperText('Basis points, e.g. 8300 = 0.83')
                    ->numeric()
                    ->required(),
                Toggle::make('is_active')
                    ->required()
                    ->default(true),
                Toggle::make('is_base')
                    ->required(),
                TextInput::make('sort_order')
                    ->numeric()
                    ->default(0)
                    ->required(),
            ]);
    }
}
