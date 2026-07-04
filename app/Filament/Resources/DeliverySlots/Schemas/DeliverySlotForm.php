<?php

namespace App\Filament\Resources\DeliverySlots\Schemas;

use App\Support\Money;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Schema;

class DeliverySlotForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('shipping_zone_id')
                    ->relationship('shippingZone', 'name')
                    ->required(),
                DatePicker::make('date')
                    ->required(),
                TimePicker::make('start_time')
                    ->required(),
                TimePicker::make('end_time')
                    ->required(),
                TextInput::make('capacity')
                    ->required()
                    ->numeric(),
                TextInput::make('booked_count')
                    ->label('Booked count')
                    ->numeric()
                    ->disabled()
                    ->dehydrated(false)
                    ->helperText('Maintained by DeliverySlotBookingService — not editable here.'),
                TextInput::make('surcharge_paise')
                    ->label('Surcharge (₹)')
                    ->numeric()
                    ->default(0)
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->toRupeesString() : $state)
                    ->dehydrateStateUsing(fn ($state) => Money::ofRupees((string) $state)),
            ]);
    }
}
