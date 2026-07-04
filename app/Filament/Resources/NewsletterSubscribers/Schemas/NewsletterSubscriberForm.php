<?php

namespace App\Filament\Resources\NewsletterSubscribers\Schemas;

use App\Enums\NewsletterStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class NewsletterSubscriberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('email')
                    ->email()
                    ->required(),
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload(),
                Select::make('status')
                    ->options(NewsletterStatus::class)
                    ->required(),
                TextInput::make('source'),
                DateTimePicker::make('confirmed_at'),
                DateTimePicker::make('unsubscribed_at'),
                TextInput::make('token')
                    ->label('Token')
                    ->disabled()
                    ->dehydrated(false)
                    ->hiddenOn('create'),
            ]);
    }
}
