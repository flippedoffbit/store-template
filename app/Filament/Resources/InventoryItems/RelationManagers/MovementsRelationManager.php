<?php

namespace App\Filament\Resources\InventoryItems\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * The inventory movement log is a system-generated audit trail written
 * exclusively by StockReservationService — fully read-only, no
 * create/edit/delete of any kind.
 */
class MovementsRelationManager extends RelationManager
{
    protected static string $relationship = 'movements';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                //
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('type')
                    ->badge(),
                TextColumn::make('quantity')
                    ->numeric(),
                TextColumn::make('reference_type')
                    ->label('Reference type'),
                TextColumn::make('reference_id')
                    ->label('Reference ID'),
                TextColumn::make('actor.name')
                    ->label('Actor'),
                TextColumn::make('note')
                    ->wrap()
                    ->limit(80),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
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

    public function canCreate(): bool
    {
        return false;
    }

    public function canEdit(Model $record): bool
    {
        return false;
    }

    public function canDelete(Model $record): bool
    {
        return false;
    }
}
