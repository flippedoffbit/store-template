<?php

namespace App\Filament\Resources\CustomerGroups\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CustomerGroupForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('slug')
                    ->required(),
                TextInput::make('discount_bps')
                    ->label('Discount (bps)')
                    ->numeric()
                    ->required()
                    ->default(0),
                Toggle::make('tax_exempt')
                    ->required(),
                Toggle::make('is_default')
                    ->required(),
            ]);
    }
}
