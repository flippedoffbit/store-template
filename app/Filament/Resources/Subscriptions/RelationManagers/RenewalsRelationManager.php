<?php

namespace App\Filament\Resources\Subscriptions\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * subscription_renewals is written exclusively by SubscriptionRenewalService
 * — view-only, no create/edit/delete/associate actions.
 */
class RenewalsRelationManager extends RelationManager
{
    protected static string $relationship = 'renewals';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('status')
            ->defaultSort('scheduled_for', 'desc')
            ->columns([
                TextColumn::make('status')
                    ->badge()
                    ->searchable(),
                TextColumn::make('attempt')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('scheduled_for')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('processed_at')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('failure_reason')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('order.number')
                    ->label('Order')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('payment.ulid')
                    ->label('Payment')
                    ->placeholder('-')
                    ->searchable(),
            ])
            ->filters([])
            ->headerActions([])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
