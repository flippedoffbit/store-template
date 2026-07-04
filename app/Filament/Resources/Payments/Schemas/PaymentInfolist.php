<?php

namespace App\Filament\Resources\Payments\Schemas;

use App\Support\Money;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

/**
 * Payment is view-only — its state is owned exclusively by
 * PaymentStateMachine (see PaymentResource::canCreate()). This infolist
 * is the entire "form" experience for a payment record; there is no
 * edit page.
 */
class PaymentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('ulid'),
                TextEntry::make('order.number')
                    ->label('Order'),
                TextEntry::make('paymentGateway.display_name')
                    ->label('Payment gateway'),
                TextEntry::make('gateway_code'),
                TextEntry::make('state')
                    ->badge(),
                TextEntry::make('amount_paise')
                    ->label('Amount')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
                TextEntry::make('fee_paise')
                    ->label('Fee')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
                TextEntry::make('currency'),
                TextEntry::make('gateway_payment_id')
                    ->placeholder('-'),
                TextEntry::make('gateway_order_id')
                    ->placeholder('-'),
                TextEntry::make('idempotency_key'),
                TextEntry::make('paymentToken.id')
                    ->label('Payment token')
                    ->placeholder('-'),
                IconEntry::make('is_partial')
                    ->boolean(),
                TextEntry::make('deposit_paise')
                    ->label('Deposit')
                    ->placeholder('-')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
                TextEntry::make('attempt_number')
                    ->numeric(),
                TextEntry::make('initiated_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('paid_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('failed_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('expires_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('verify_attempts')
                    ->numeric(),
                TextEntry::make('last_verified_at')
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
