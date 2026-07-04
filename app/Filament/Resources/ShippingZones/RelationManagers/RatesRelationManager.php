<?php

namespace App\Filament\Resources\ShippingZones\RelationManagers;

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

class RatesRelationManager extends RelationManager
{
    protected static string $relationship = 'rates';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('shipping_class_id')
                    ->relationship('shippingClass', 'name'),
                TextInput::make('name')
                    ->required(),
                TextInput::make('min_weight_grams')
                    ->numeric(),
                TextInput::make('max_weight_grams')
                    ->numeric(),
                TextInput::make('min_cart_paise')
                    ->label('Min cart (₹)')
                    ->numeric()
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->toRupeesString() : $state)
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? Money::ofRupees((string) $state) : null),
                TextInput::make('max_cart_paise')
                    ->label('Max cart (₹)')
                    ->numeric()
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->toRupeesString() : $state)
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? Money::ofRupees((string) $state) : null),
                TextInput::make('rate_paise')
                    ->label('Rate (₹)')
                    ->required()
                    ->numeric()
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->toRupeesString() : $state)
                    ->dehydrateStateUsing(fn ($state) => Money::ofRupees((string) $state)),
                TextInput::make('no_class_cost_paise')
                    ->label('No-class cost (₹)')
                    ->numeric()
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->toRupeesString() : $state)
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? Money::ofRupees((string) $state) : null),
                TextInput::make('sort_order')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('shippingClass.name')
                    ->searchable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('min_weight_grams')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('max_weight_grams')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('min_cart_paise')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state)
                    ->sortable(),
                TextColumn::make('max_cart_paise')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state)
                    ->sortable(),
                TextColumn::make('rate_paise')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state)
                    ->sortable(),
                TextColumn::make('no_class_cost_paise')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state)
                    ->sortable(),
                TextColumn::make('sort_order')
                    ->numeric()
                    ->sortable(),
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
