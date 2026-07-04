<?php

namespace App\Filament\Resources\PaymentGateways\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PaymentGatewayForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->required(),
                TextInput::make('driver')
                    ->required(),
                TextInput::make('display_name')
                    ->required(),
                Toggle::make('is_enabled')
                    ->required(),
                Select::make('mode')
                    ->options([
                        'sandbox' => 'Sandbox',
                        'live' => 'Live',
                    ])
                    ->required()
                    ->default('sandbox'),
                // Encrypted (`credentials` cast is `encrypted:array`) — KeyValue round-trips
                // through the array cast fine, Filament never sees the raw ciphertext.
                KeyValue::make('credentials')
                    ->columnSpanFull(),
                KeyValue::make('config')
                    ->columnSpanFull(),
                Toggle::make('supports_webhooks')
                    ->required(),
                Toggle::make('supports_polling')
                    ->required(),
                KeyValue::make('fee_rules')
                    ->columnSpanFull(),
                TextInput::make('sort_order')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('logo_path'),
            ]);
    }
}
