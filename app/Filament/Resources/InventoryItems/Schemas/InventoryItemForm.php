<?php

namespace App\Filament\Resources\InventoryItems\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class InventoryItemForm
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
                TextInput::make('on_hand')
                    ->helperText('Mutated only by StockReservationService (reserve/commit/release/restock) — read-only here to protect the reservation ledger.')
                    ->numeric()
                    ->disabled()
                    ->dehydrated(false),
                TextInput::make('reserved')
                    ->helperText('Mutated only by StockReservationService — read-only here to protect the reservation ledger.')
                    ->numeric()
                    ->disabled()
                    ->dehydrated(false),
                TextInput::make('safety_stock')
                    ->required()
                    ->numeric()
                    ->default(0),
                Toggle::make('backorderable')
                    ->required(),
                TextInput::make('low_stock_threshold')
                    ->numeric(),
            ]);
    }
}
