<?php

namespace App\Filament\Resources\PaymentProxies\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PaymentProxyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                Select::make('gateway_id')
                    ->relationship('gateway', 'display_name')
                    ->required(),
                TextInput::make('transformer_class')
                    ->required(),
                // `shared_secret` is an `encrypted` cast — treat this write-only:
                // never display the decrypted value, and only overwrite it when
                // the admin actually types a new one (blank leaves it unchanged).
                TextInput::make('shared_secret')
                    ->label('Shared secret')
                    ->password()
                    ->revealable()
                    ->afterStateHydrated(fn ($component) => $component->state(null))
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? $state : null)
                    ->dehydrated(fn ($state) => filled($state))
                    ->required(fn (string $operation) => $operation === 'create')
                    ->helperText('Leave blank to keep the existing secret unchanged.'),
                TextInput::make('hmac_algo')
                    ->required()
                    ->default('sha256'),
                TextInput::make('hmac_header'),
                Toggle::make('is_active')
                    ->required(),
                KeyValue::make('config')
                    ->columnSpanFull(),
            ]);
    }
}
