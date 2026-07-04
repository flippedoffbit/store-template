<?php

namespace App\Filament\Resources\Refunds\Schemas;

use App\Support\Money;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

/**
 * Refund is view-only — its state is owned exclusively by
 * RefundStateMachine (see RefundResource::canCreate()).
 */
class RefundInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('ulid'),
                TextEntry::make('payment.ulid')
                    ->label('Payment'),
                TextEntry::make('order.number')
                    ->label('Order'),
                TextEntry::make('amount_paise')
                    ->label('Amount')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
                TextEntry::make('state')
                    ->badge(),
                TextEntry::make('reason')
                    ->placeholder('-'),
                TextEntry::make('gateway_refund_id')
                    ->placeholder('-'),
                TextEntry::make('requestedBy.name')
                    ->label('Requested by')
                    ->placeholder('-'),
                TextEntry::make('idempotency_key'),
                TextEntry::make('processed_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('failure_reason')
                    ->placeholder('-'),
                TextEntry::make('meta')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
