<?php

namespace App\Filament\Resources\PriceLists\RelationManagers;

use App\Support\Money;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('product_variant_id')
                    ->label('Product variant')
                    ->relationship('productVariant', 'sku')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('price_paise')
                    ->label('Price (₹)')
                    ->numeric()
                    ->required()
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->toRupeesString() : $state)
                    ->dehydrateStateUsing(fn ($state) => Money::ofRupees((string) $state)),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('productVariant.sku')
                    ->label('SKU')
                    ->searchable(),
                TextColumn::make('price_paise')
                    ->label('Price')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
