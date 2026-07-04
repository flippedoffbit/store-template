<?php

namespace App\Filament\Resources\TaxZones\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TaxZoneForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('state_code')
                    ->required(),
                TextInput::make('state_name')
                    ->required(),
                Toggle::make('is_union_territory')
                    ->required(),
            ]);
    }
}
