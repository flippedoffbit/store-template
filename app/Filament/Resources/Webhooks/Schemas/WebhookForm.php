<?php

namespace App\Filament\Resources\Webhooks\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class WebhookForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('topic')
                    ->required(),
                TextInput::make('delivery_url')
                    ->label('Delivery URL')
                    ->url()
                    ->required(),
                TextInput::make('secret')
                    ->password()
                    ->revealable()
                    ->required(fn (string $operation) => $operation === 'create')
                    ->helperText('Leave blank to keep the current secret unchanged. The stored value is never displayed.')
                    ->formatStateUsing(fn () => null)
                    ->dehydrateStateUsing(fn (?string $state) => filled($state) ? $state : null)
                    ->dehydrated(fn (?string $state) => filled($state)),
                TextInput::make('api_version'),
                Toggle::make('is_active')
                    ->required()
                    ->default(true),
                TextInput::make('failure_count')
                    ->numeric()
                    ->disabled()
                    ->dehydrated(false),
            ]);
    }
}
