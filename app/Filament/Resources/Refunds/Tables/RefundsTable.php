<?php

namespace App\Filament\Resources\Refunds\Tables;

use App\Enums\RefundState;
use App\Support\Money;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Refund is view-only (see RefundResource) — no edit/delete/bulk actions,
 * only ViewAction.
 */
class RefundsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('ulid')
                    ->searchable(),
                TextColumn::make('payment.ulid')
                    ->label('Payment')
                    ->searchable(),
                TextColumn::make('order.number')
                    ->label('Order')
                    ->searchable(),
                TextColumn::make('amount_paise')
                    ->label('Amount')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state)
                    ->sortable(),
                TextColumn::make('state')
                    ->badge()
                    ->searchable(),
                TextColumn::make('reason')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('processed_at')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('failure_reason')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
                SelectFilter::make('state')
                    ->options(RefundState::class),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([]);
    }
}
