<?php

namespace App\Filament\Resources\GiftCards\Schemas;

use App\Enums\GiftCardStatus;
use App\Support\Money;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class GiftCardForm
{
    /**
     * `code` is meant to be stored hashed (see docs/BUILD_PLAN.md's
     * `code⚿(hashed)` note) — the raw value must never be shown or
     * editable again once a card exists. It's only ever entered on the
     * create form; on edit it's hidden and excluded from the save
     * payload entirely. `initial_balance_paise` is set once at creation
     * and likewise locked afterwards. `balance_paise` is a running ledger
     * total (see GiftCardTransaction) so it's always read-only here.
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('ulid')
                    ->label('ULID')
                    ->disabled()
                    ->dehydrated(false),
                TextInput::make('code')
                    ->required()
                    ->visible(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create'),
                TextInput::make('initial_balance_paise')
                    ->label('Initial balance (₹)')
                    ->numeric()
                    ->required()
                    ->visible(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create')
                    ->dehydrateStateUsing(fn ($state) => Money::ofRupees((string) $state)),
                TextInput::make('balance_paise')
                    ->label('Balance (₹)')
                    ->numeric()
                    ->disabled()
                    ->dehydrated(false)
                    ->helperText('Only ever changed by creating a gift card transaction (ledger entry).')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->toRupeesString() : $state),
                TextInput::make('currency')
                    ->required()
                    ->default('INR'),
                Select::make('status')
                    ->options(GiftCardStatus::class)
                    ->required(),
                Select::make('purchaser_user_id')
                    ->label('Purchaser')
                    ->relationship('purchaser', 'name')
                    ->searchable()
                    ->preload(),
                TextInput::make('recipient_email')
                    ->email(),
                Textarea::make('message')
                    ->columnSpanFull(),
                Select::make('issued_by')
                    ->options([
                        'purchase' => 'Purchase',
                        'admin' => 'Admin',
                    ])
                    ->required()
                    ->default('purchase'),
                Select::make('order_id')
                    ->relationship('order', 'id')
                    ->searchable()
                    ->preload(),
                DateTimePicker::make('expires_at'),
                DateTimePicker::make('activated_at'),
            ]);
    }
}
