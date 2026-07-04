<?php

namespace App\Filament\Resources\Referrals\Schemas;

use App\Enums\ReferralStatus;
use App\Support\Money;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ReferralForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('referrer_user_id')
                    ->label('Referrer')
                    ->relationship('referrer', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('referred_email')
                    ->email(),
                Select::make('referred_user_id')
                    ->label('Referred user')
                    ->relationship('referredUser', 'name')
                    ->searchable()
                    ->preload(),
                TextInput::make('code')
                    ->required(),
                Select::make('status')
                    ->options(ReferralStatus::class)
                    ->required(),
                Select::make('order_id')
                    ->relationship('order', 'id')
                    ->searchable()
                    ->preload(),
                TextInput::make('reward_paise')
                    ->label('Reward (₹)')
                    ->numeric()
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->toRupeesString() : $state)
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? Money::ofRupees((string) $state) : null),
                DateTimePicker::make('converted_at'),
            ]);
    }
}
