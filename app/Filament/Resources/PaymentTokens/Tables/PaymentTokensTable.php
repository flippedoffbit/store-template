<?php

namespace App\Filament\Resources\PaymentTokens\Tables;

use App\Enums\PaymentTokenType;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * PaymentToken is view-only (see PaymentTokenResource) — no
 * create/edit/delete/bulk actions.
 */
class PaymentTokensTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->searchable(),
                TextColumn::make('paymentGateway.display_name')
                    ->label('Gateway')
                    ->searchable(),
                TextColumn::make('type')
                    ->badge()
                    ->searchable(),
                TextColumn::make('brand')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('last_four')
                    ->label('Last 4')
                    ->placeholder('-'),
                TextColumn::make('expiry_month')
                    ->label('Exp. month')
                    ->numeric()
                    ->placeholder('-'),
                TextColumn::make('expiry_year')
                    ->label('Exp. year')
                    ->numeric()
                    ->placeholder('-'),
                IconColumn::make('is_default')
                    ->boolean(),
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
                SelectFilter::make('type')
                    ->options(PaymentTokenType::class),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
