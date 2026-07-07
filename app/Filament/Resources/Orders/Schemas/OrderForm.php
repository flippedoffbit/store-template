<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderCreatedVia;
use App\Enums\OrderStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('ulid')
                    ->label('ULID')
                    ->disabled(),
                TextInput::make('number')
                    ->disabled(),
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->disabled(),
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->disabled(),
                TextInput::make('phone')
                    ->tel(),
                Select::make('status')
                    ->options(OrderStatus::class)
                    ->disabled(),
                TextInput::make('currency')
                    ->disabled(),

                TextInput::make('items_subtotal_paise')
                    ->label('Items subtotal (₹)')
                    ->money()
                    ->disabled(),
                TextInput::make('discount_total_paise')
                    ->label('Discount total (₹)')
                    ->money()
                    ->disabled(),
                TextInput::make('shipping_total_paise')
                    ->label('Shipping total (₹)')
                    ->money()
                    ->disabled(),
                TextInput::make('tax_total_paise')
                    ->label('Tax total (₹)')
                    ->money()
                    ->disabled(),
                TextInput::make('fee_total_paise')
                    ->label('Fee total (₹)')
                    ->money()
                    ->disabled(),
                TextInput::make('grand_total_paise')
                    ->label('Grand total (₹)')
                    ->money()
                    ->disabled(),
                TextInput::make('paid_total_paise')
                    ->label('Paid total (₹)')
                    ->money()
                    ->disabled(),
                TextInput::make('refunded_total_paise')
                    ->label('Refunded total (₹)')
                    ->money()
                    ->disabled(),

                Select::make('coupon_id')
                    ->relationship('coupon', 'name')
                    ->disabled(),
                TextInput::make('coupon_code')
                    ->disabled(),
                TextInput::make('shipping_method')
                    ->disabled(),
                Select::make('created_via')
                    ->options(OrderCreatedVia::class)
                    ->disabled(),
                Toggle::make('is_editable')
                    ->disabled(),
                Textarea::make('customer_note')
                    ->columnSpanFull(),
                TextInput::make('gift_message'),
                Select::make('parent_order_id')
                    ->relationship('parentOrder', 'number')
                    ->disabled(),
                DateTimePicker::make('placed_at')
                    ->disabled(),
                DateTimePicker::make('cancelled_at')
                    ->disabled(),
                Textarea::make('notes')
                    ->columnSpanFull()
                    ->disabled(),
                Textarea::make('meta')
                    ->columnSpanFull()
                    ->disabled()
                    ->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state, JSON_PRETTY_PRINT) : $state),
                Select::make('pickup_location_id')
                    ->relationship('pickupLocation', 'name')
                    ->disabled(),
                Select::make('delivery_slot_id')
                    ->relationship('deliverySlot', 'id')
                    ->disabled(),
            ]);
    }
}
