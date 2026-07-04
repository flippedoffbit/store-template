<?php

namespace App\Filament\Resources\Payments\RelationManagers;

use App\Enums\PaymentCallbackProcessStatus;
use App\Jobs\ProcessPaymentCallbackJob;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * payment_callbacks is raw gateway webhook/redirect/poll traffic — view-only
 * except for "Replay", the one deliberate admin action here (re-queues
 * ingestion, e.g. after fixing a downstream issue that caused it to fail).
 */
class CallbacksRelationManager extends RelationManager
{
    protected static string $relationship = 'callbacks';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('direction')
            ->defaultSort('received_at', 'desc')
            ->columns([
                TextColumn::make('direction')
                    ->badge()
                    ->searchable(),
                TextColumn::make('process_status')
                    ->badge()
                    ->searchable(),
                IconColumn::make('signature_valid')
                    ->boolean(),
                TextColumn::make('received_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('processed_at')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('error')
                    ->limit(60)
                    ->placeholder('-')
                    ->searchable(),
            ])
            ->filters([])
            ->headerActions([])
            ->recordActions([
                Action::make('replay')
                    ->label('Replay')
                    ->icon('heroicon-o-arrow-path')
                    ->requiresConfirmation()
                    ->visible(fn () => auth()->user()?->hasAnyRole(['owner', 'manager']) ?? false)
                    ->action(function ($record) {
                        $record->update(['process_status' => PaymentCallbackProcessStatus::Pending, 'error' => null]);
                        ProcessPaymentCallbackJob::dispatch($record->id);

                        Notification::make()->title('Callback re-queued for processing')->success()->send();
                    }),
            ])
            ->toolbarActions([]);
    }
}
