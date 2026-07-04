<?php

namespace App\Filament\Resources\GiftCards\Tables;

use App\Support\Money;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class GiftCardsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('ulid')
                    ->label('ULID')
                    ->searchable(),
                TextColumn::make('code')
                    ->label('Code')
                    ->formatStateUsing(fn (): string => '•••• •••• ••••')
                    ->tooltip('The code is stored hashed and cannot be displayed.'),
                TextColumn::make('balance_paise')
                    ->label('Balance')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state)
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->searchable(),
                TextColumn::make('purchaser.name')
                    ->label('Purchaser')
                    ->searchable(),
                TextColumn::make('recipient_email')
                    ->searchable(),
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
