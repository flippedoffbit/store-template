<?php

namespace App\Filament\Resources\PriceTiers\Schemas;

use App\Support\Money;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PriceTierForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('product_variant_id')
                    ->label('Product variant')
                    ->relationship('productVariant', 'sku')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('customer_group_id')
                    ->label('Customer group')
                    ->relationship('customerGroup', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('min_quantity')
                    ->required()
                    ->numeric(),
                TextInput::make('price_paise')
                    ->label('Price (₹)')
                    ->numeric()
                    ->required()
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->toRupeesString() : $state)
                    ->dehydrateStateUsing(fn ($state) => Money::ofRupees((string) $state)),
            ]);
    }
}
