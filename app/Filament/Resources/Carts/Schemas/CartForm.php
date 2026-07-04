<?php

namespace App\Filament\Resources\Carts\Schemas;

use App\Enums\CartStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CartForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('ulid')
                    ->label('ULID')
                    ->disabled(),
                Select::make('user_id')
                    ->relationship('user', 'name'),
                Select::make('status')
                    ->options(CartStatus::class)
                    ->default('active')
                    ->required(),
                TextInput::make('currency')
                    ->required()
                    ->default('INR'),
                Select::make('coupon_id')
                    ->relationship('coupon', 'name'),
                Textarea::make('notes')
                    ->columnSpanFull(),
                DateTimePicker::make('expires_at'),
            ]);
    }
}
