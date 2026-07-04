<?php

namespace App\Filament\Resources\Coupons\Tables;

use App\Support\Money;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CouponsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->searchable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('type')
                    ->badge()
                    ->searchable(),
                TextColumn::make('value')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('applies_to')
                    ->badge()
                    ->searchable(),
                TextColumn::make('min_cart_subtotal_paise')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state)
                    ->sortable(),
                TextColumn::make('max_discount_paise')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state)
                    ->sortable(),
                TextColumn::make('min_quantity')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('max_quantity')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('usage_limit_global')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('usage_limit_per_user')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('used_count')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_stackable')
                    ->boolean(),
                IconColumn::make('is_individual_use')
                    ->boolean(),
                IconColumn::make('exclude_sale_items')
                    ->boolean(),
                IconColumn::make('first_order_only')
                    ->boolean(),
                IconColumn::make('is_active')
                    ->boolean(),
                TextColumn::make('starts_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('expires_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
