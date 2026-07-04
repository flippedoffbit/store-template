<?php

namespace App\Filament\Resources\Carts\RelationManagers;

use App\Support\Money;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Cart contents come from the storefront, not the admin — view only,
 * no create/edit here.
 */
class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('productVariant.sku')
                    ->label('Variant SKU')
                    ->disabled(),
                TextInput::make('quantity')
                    ->numeric()
                    ->disabled(),
                TextInput::make('unit_price_paise')
                    ->label('Unit price (₹)')
                    ->disabled()
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('productVariant.sku')
                    ->label('Variant SKU')
                    ->searchable(),
                TextColumn::make('quantity')
                    ->numeric(),
                TextColumn::make('unit_price_paise')
                    ->label('Unit price (₹)')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
                TextColumn::make('added_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                //
            ])
            ->recordActions([
                //
            ])
            ->toolbarActions([
                //
            ]);
    }
}
