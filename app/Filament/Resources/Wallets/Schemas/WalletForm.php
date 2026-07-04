<?php

namespace App\Filament\Resources\Wallets\Schemas;

use App\Support\Money;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class WalletForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('balance_paise')
                    ->label('Balance (₹)')
                    ->numeric()
                    ->disabled()
                    ->dehydrated(false)
                    ->helperText('Only ever changed by creating a wallet transaction (ledger entry).')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->toRupeesString() : $state),
                TextInput::make('currency')
                    ->required()
                    ->default('INR'),
            ]);
    }
}
