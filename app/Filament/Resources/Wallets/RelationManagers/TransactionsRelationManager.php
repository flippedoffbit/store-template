<?php

namespace App\Filament\Resources\Wallets\RelationManagers;

use App\Support\Money;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Wallet transactions are an append-only ledger — the running balance on
 * the wallet is only ever mutated by creating one of these rows via a
 * dedicated service (not built yet). Fully view-only here: no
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
            ->recordTitleAttribute('ulid')
            ->columns([
                TextColumn::make('type')
                    ->badge(),
                TextColumn::make('amount_paise')
                    ->label('Amount')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
                TextColumn::make('balance_after_paise')
                    ->label('Balance after')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
                TextColumn::make('source')
                    ->badge(),
                TextColumn::make('reference_type')
                    ->label('Reference'),
                TextColumn::make('note')
                    ->wrap()
                    ->limit(80),
                TextColumn::make('actor_id'),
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
