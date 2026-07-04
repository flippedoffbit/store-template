<?php

namespace App\Filament\Resources\LoyaltyAccounts\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Loyalty transactions are an append-only ledger — points_balance and
 * lifetime_points are only ever mutated by creating one of these rows via
 * a dedicated service (not built yet). Fully view-only here: no
 * create/edit/delete of any kind.
 */
class TransactionsRelationManager extends RelationManager
{
    protected static string $relationship = 'transactions';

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
                TextColumn::make('points')
                    ->numeric(),
                TextColumn::make('order.id')
                    ->label('Order'),
                TextColumn::make('expires_at')
                    ->dateTime(),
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
}
