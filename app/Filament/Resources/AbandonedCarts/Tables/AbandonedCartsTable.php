<?php

namespace App\Filament\Resources\AbandonedCarts\Tables;

use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AbandonedCartsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('cart_id')
                    ->label('Cart')
                    ->sortable(),
                TextColumn::make('email')
                    ->searchable(),
                TextColumn::make('recoveredOrder.id')
                    ->label('Recovered order'),
                TextColumn::make('reminders_sent')
                    ->sortable(),
                TextColumn::make('last_reminder_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('recovered_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('markRecovered')
                    ->label('Mark recovered')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn ($record) => $record->recovered_at === null)
                    ->action(function ($record): void {
                        $record->update(['recovered_at' => now()]);

                        Notification::make()->title('Cart marked as recovered')->success()->send();
                    }),
                ViewAction::make(),
            ])
            ->toolbarActions([
                //
            ]);
    }
}
