<?php

namespace App\Filament\Widgets;

use App\Enums\PaymentState;
use App\Models\Payment;
use App\Support\Money;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class StuckPaymentsWidget extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    /** Mirrors ReconcilePayments::STALE_AFTER_MINUTES. */
    private const STALE_AFTER_MINUTES = 15;

    public function table(Table $table): Table
    {
        $threshold = now()->subMinutes(self::STALE_AFTER_MINUTES);

        return $table
            ->heading('Stuck payments')
            ->query(
                Payment::query()
                    ->whereIn('state', [PaymentState::Processing, PaymentState::Verifying])
                    ->where(function ($query) use ($threshold) {
                        $query->whereNull('last_verified_at')->orWhere('last_verified_at', '<', $threshold);
                    })
            )
            ->defaultSort('last_verified_at')
            ->columns([
                TextColumn::make('order.number')->label('Order'),
                TextColumn::make('gateway_code'),
                TextColumn::make('state')->badge(),
                TextColumn::make('amount_paise')
                    ->label('Amount')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
                TextColumn::make('last_verified_at')->dateTime()->placeholder('never'),
            ])
            ->paginated([5]);
    }
}
