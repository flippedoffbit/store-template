<?php

namespace App\Filament\Resources\Addresses\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AddressForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('label'),
                TextInput::make('name')
                    ->required(),
                TextInput::make('line1')
                    ->label('Address line 1')
                    ->required(),
                TextInput::make('line2')
                    ->label('Address line 2'),
                TextInput::make('city')
                    ->required(),
                TextInput::make('state')
                    ->required(),
                TextInput::make('state_code'),
                TextInput::make('pincode')
                    ->required(),
                TextInput::make('country')
                    ->required()
                    ->default('IN'),
                TextInput::make('phone')
                    ->tel(),
                TextInput::make('gstin')
                    ->label('GSTIN'),
                Toggle::make('is_default_billing')
                    ->required(),
                Toggle::make('is_default_shipping')
                    ->required(),
            ]);
    }
}
