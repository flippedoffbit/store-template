<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Enums\BundlePriceMode;
use App\Support\Money;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Manages the component items of a product whose product_type is "bundle"
 * (Product::bundleItems() -> ProductBundle rows keyed by bundle_product_id).
 */
class BundleItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'bundleItems';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('item_product_id')
                    ->label('Item product')
                    ->relationship('itemProduct', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('item_variant_id')
                    ->label('Item variant')
                    ->relationship('itemVariant', 'sku')
                    ->searchable()
                    ->preload(),
                TextInput::make('quantity')
                    ->numeric()
                    ->required()
                    ->default(1),
                Toggle::make('is_optional')
                    ->required()
                    ->default(false),
                Select::make('price_mode')
                    ->options(BundlePriceMode::class)
                    ->default('inherit')
                    ->required()
                    ->live(),
                TextInput::make('override_price_paise')
                    ->label('Override price (₹)')
                    ->numeric()
                    ->visible(fn ($get) => $get('price_mode') === 'fixed')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->toRupeesString() : $state)
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? Money::ofRupees((string) $state) : null),
                TextInput::make('discount_bps')
                    ->label('Discount (bps)')
                    ->numeric()
                    ->visible(fn ($get) => $get('price_mode') === 'discount'),
                TextInput::make('sort_order')
                    ->numeric()
                    ->default(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('itemProduct.name')
                    ->label('Item product')
                    ->searchable(),
                TextColumn::make('itemVariant.sku')
                    ->label('Item variant')
                    ->searchable(),
                TextColumn::make('quantity')
                    ->numeric(),
                IconColumn::make('is_optional')
                    ->boolean(),
                TextColumn::make('price_mode')
                    ->badge(),
                TextColumn::make('override_price_paise')
                    ->label('Override price')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
                TextColumn::make('sort_order')
                    ->numeric()
                    ->sortable(),
            ])
            ->defaultSort('sort_order')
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
