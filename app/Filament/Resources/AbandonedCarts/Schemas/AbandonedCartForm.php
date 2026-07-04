<?php

namespace App\Filament\Resources\AbandonedCarts\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class AbandonedCartForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('cart_id')
                    ->relationship('cart', 'id')
                    ->disabled()
                    ->dehydrated(false),
                TextInput::make('email')
                    ->email()
                    ->disabled()
                    ->dehydrated(false),
                Select::make('recovered_order_id')
                    ->label('Recovered order')
                    ->relationship('recoveredOrder', 'id')
                    ->disabled()
                    ->dehydrated(false),
                TextInput::make('reminders_sent')
                    ->numeric()
                    ->disabled()
                    ->dehydrated(false),
                DateTimePicker::make('last_reminder_at')
                    ->disabled()
                    ->dehydrated(false),
                DateTimePicker::make('recovered_at')
                    ->disabled()
                    ->dehydrated(false),
            ]);
    }
}
