<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Support\Money;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Order line items are immutable snapshots captured at order-creation
 * time (OrderCreationService) — view only, no create/edit/delete here.
 */
class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->disabled(),
                TextInput::make('variant_name')
                    ->disabled(),
                TextInput::make('sku')
                    ->disabled(),
                TextInput::make('hsn_code')
                    ->disabled(),
                TextInput::make('quantity')
                    ->numeric()
                    ->disabled(),
                TextInput::make('unit_price_paise')
                    ->label('Unit price (₹)')
                    ->disabled()
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
                TextInput::make('line_subtotal_paise')
                    ->label('Line subtotal (₹)')
                    ->disabled()
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
                TextInput::make('discount_paise')
                    ->label('Discount (₹)')
                    ->disabled()
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
                TextInput::make('tax_paise')
                    ->label('Tax (₹)')
                    ->disabled()
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
                TextInput::make('line_total_paise')
                    ->label('Line total (₹)')
                    ->disabled()
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('variant_name'),
                TextColumn::make('sku')
                    ->searchable(),
                TextColumn::make('quantity')
                    ->numeric(),
                TextColumn::make('unit_price_paise')
                    ->label('Unit price (₹)')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
                TextColumn::make('line_total_paise')
                    ->label('Line total (₹)')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                //
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([
                //
            ]);
    }
}
