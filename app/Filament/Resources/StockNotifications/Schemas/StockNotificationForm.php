<?php

namespace App\Filament\Resources\StockNotifications\Schemas;

use App\Enums\StockNotificationStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class StockNotificationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('product_variant_id')
                    ->label('Product variant')
                    ->relationship('productVariant', 'sku')
                    ->disabled()
                    ->dehydrated(false),
                TextInput::make('email')
                    ->email()
                    ->disabled()
                    ->dehydrated(false),
                Select::make('status')
                    ->options(StockNotificationStatus::class)
                    ->required(),
                DateTimePicker::make('notified_at')
                    ->disabled()
                    ->dehydrated(false),
            ]);
    }
}
