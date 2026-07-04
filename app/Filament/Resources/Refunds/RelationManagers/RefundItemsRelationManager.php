<?php

namespace App\Filament\Resources\Refunds\RelationManagers;

use App\Support\Money;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * order_refund_items is the immutable per-line breakdown of a refund —
 * view-only, no create/edit/delete/associate actions.
 */
class RefundItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'refundItems';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('quantity')
            ->columns([
                TextColumn::make('orderItem.name')
                    ->label('Order item')
                    ->searchable(),
                TextColumn::make('quantity')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('amount_paise')
                    ->label('Amount')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state)
                    ->sortable(),
                TextColumn::make('tax_paise')
                    ->label('Tax')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state)
                    ->sortable(),
                IconColumn::make('restock')
                    ->boolean(),
            ])
            ->filters([])
            ->headerActions([])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
