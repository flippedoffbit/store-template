<?php

namespace App\Filament\Resources\Payments\Tables;

use App\Enums\PaymentState;
use App\Support\Money;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Payment is view-only (see PaymentResource) — no edit/delete/bulk
 * actions, only ViewAction.
 */
class PaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('ulid')
                    ->searchable(),
                TextColumn::make('order.number')
                    ->label('Order')
                    ->searchable(),
                TextColumn::make('gateway_code')
                    ->searchable(),
                TextColumn::make('state')
                    ->badge()
                    ->searchable(),
                TextColumn::make('amount_paise')
                    ->label('Amount')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state)
                    ->sortable(),
                TextColumn::make('attempt_number')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('initiated_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('paid_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('failed_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('expires_at')
                    ->dateTime()
                    ->sortable(),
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
                    ->options(PaymentState::class),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([]);
    }
}
