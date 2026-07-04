<?php

namespace App\Filament\Resources\Refunds\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * refund_transitions is an append-only audit log written exclusively by
 * RefundStateMachine — view-only, no create/edit/delete/associate actions.
 */
class TransitionsRelationManager extends RelationManager
{
    protected static string $relationship = 'transitions';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('to_state')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('from_state')
                    ->badge()
                    ->searchable(),
                TextColumn::make('to_state')
                    ->badge()
                    ->searchable(),
                TextColumn::make('actor_type')
                    ->badge()
                    ->searchable(),
                TextColumn::make('actor_id')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('reason')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([])
            ->headerActions([])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
