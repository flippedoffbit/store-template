<?php

namespace App\Filament\Resources\ShippingZones\Schemas;

use App\Enums\ShippingStrategy;
use App\Enums\ShippingZoneType;
use App\Support\Money;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ShippingZoneForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                Select::make('type')
                    ->options(ShippingZoneType::class)
                    ->required(),
                Select::make('strategy')
                    ->options(ShippingStrategy::class)
                    ->required(),
                Toggle::make('is_active')
                    ->required(),
                TextInput::make('sort_order')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('free_shipping_threshold_paise')
                    ->label('Free shipping threshold (₹)')
                    ->numeric()
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->toRupeesString() : $state)
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? Money::ofRupees((string) $state) : null),
            ]);
    }
}
