<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Support\Money;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    protected static ?string $recordTitleAttribute = 'sku';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('sku')
                    ->label('SKU')
                    ->required(),
                TextInput::make('name'),
                Select::make('image_id')
                    ->label('Image')
                    ->relationship('image', 'path')
                    ->searchable()
                    ->preload(),
                TextInput::make('price_paise')
                    ->label('Price (₹)')
                    ->numeric()
                    ->required()
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->toRupeesString() : $state)
                    ->dehydrateStateUsing(fn ($state) => Money::ofRupees((string) $state)),
                TextInput::make('compare_at_price_paise')
                    ->label('Compare-at price (₹)')
                    ->numeric()
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->toRupeesString() : $state)
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? Money::ofRupees((string) $state) : null),
                TextInput::make('sale_price_paise')
                    ->label('Sale price (₹)')
                    ->numeric()
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->toRupeesString() : $state)
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? Money::ofRupees((string) $state) : null),
                DateTimePicker::make('sale_starts_at'),
                DateTimePicker::make('sale_ends_at'),
                TextInput::make('cost_paise')
                    ->label('Cost (₹)')
                    ->numeric()
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->toRupeesString() : $state)
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? Money::ofRupees((string) $state) : null),
                TextInput::make('weight_grams')
                    ->numeric(),
                TextInput::make('barcode'),
                Toggle::make('is_active')
                    ->required()
                    ->default(true),
                TextInput::make('position')
                    ->numeric()
                    ->default(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('sku')
            ->columns([
                ImageColumn::make('image.path')
                    ->label('Image'),
                TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('price_paise')
                    ->label('Price')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
                TextColumn::make('sale_price_paise')
                    ->label('Sale price')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state)
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_active')
                    ->boolean(),
                TextColumn::make('position')
                    ->numeric()
                    ->sortable(),
            ])
            ->defaultSort('position')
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
