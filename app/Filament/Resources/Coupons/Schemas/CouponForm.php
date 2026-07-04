<?php

namespace App\Filament\Resources\Coupons\Schemas;

use App\Enums\CouponAppliesTo;
use App\Enums\CouponType;
use App\Support\Money;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CouponForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                Select::make('type')
                    ->options(CouponType::class)
                    ->required(),
                Select::make('applies_to')
                    ->options(CouponAppliesTo::class)
                    ->required(),
                TextInput::make('value')
                    ->required()
                    ->numeric()
                    ->helperText('Basis points for percentage coupons (1000 = 10%), paise for fixed-amount coupons.'),
                TextInput::make('min_cart_subtotal_paise')
                    ->label('Min cart subtotal (₹)')
                    ->numeric()
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->toRupeesString() : $state)
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? Money::ofRupees((string) $state) : null),
                TextInput::make('max_discount_paise')
                    ->label('Max discount (₹)')
                    ->numeric()
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->toRupeesString() : $state)
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? Money::ofRupees((string) $state) : null),
                TextInput::make('min_quantity')
                    ->numeric(),
                TextInput::make('max_quantity')
                    ->numeric(),
                TextInput::make('usage_limit_global')
                    ->numeric(),
                TextInput::make('usage_limit_per_user')
                    ->numeric(),
                TextInput::make('used_count')
                    ->numeric()
                    ->default(0)
                    ->disabled()
                    ->dehydrated(false)
                    ->helperText('Incremented automatically when a redemption is recorded.'),
                Toggle::make('is_stackable')
                    ->required(),
                Toggle::make('is_individual_use')
                    ->required(),
                Toggle::make('exclude_sale_items')
                    ->required(),
                Toggle::make('first_order_only')
                    ->required(),
                Textarea::make('email_restrictions')
                    ->label('Email restrictions (JSON array)')
                    ->helperText('JSON array of allowed email addresses, e.g. ["a@example.com","b@example.com"]. Leave blank for no restriction.')
                    ->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state) : $state)
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? json_decode((string) $state, true) : null)
                    ->columnSpanFull(),
                Textarea::make('bogo_config')
                    ->label('BOGO config (JSON)')
                    ->helperText('Buy-one-get-one configuration as raw JSON, interpreted by the matching discount strategy. Leave blank if not applicable.')
                    ->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state) : $state)
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? json_decode((string) $state, true) : null)
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->required(),
                DateTimePicker::make('starts_at'),
                DateTimePicker::make('expires_at'),
            ]);
    }
}
