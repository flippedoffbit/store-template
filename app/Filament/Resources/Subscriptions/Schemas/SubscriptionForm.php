<?php

namespace App\Filament\Resources\Subscriptions\Schemas;

use App\Enums\SubscriptionStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

/**
 * `status`, the current-period timestamps, `next_billing_at`,
 * `cycles_completed`, and `cancel_at_period_end` are owned exclusively by
 * SubscriptionRenewalService / SubscriptionManagementService — disabled
 * here so this is a display-only view of billing-cycle state, not an edit
 * path. There is no create page (see SubscriptionResource::canCreate()).
 */
class SubscriptionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('ulid')
                    ->required()
                    ->disabled(),
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                Select::make('subscription_plan_id')
                    ->relationship('plan', 'name')
                    ->required(),
                Select::make('initial_order_id')
                    ->relationship('initialOrder', 'number'),
                Select::make('payment_token_id')
                    ->relationship('paymentToken', 'id'),
                Select::make('status')
                    ->options(SubscriptionStatus::class)
                    ->default('trialing')
                    ->required()
                    ->disabled(),
                DateTimePicker::make('current_period_start')
                    ->disabled(),
                DateTimePicker::make('current_period_end')
                    ->disabled(),
                DateTimePicker::make('next_billing_at')
                    ->disabled(),
                TextInput::make('cycles_completed')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->disabled(),
                Toggle::make('cancel_at_period_end')
                    ->required()
                    ->disabled(),
                DateTimePicker::make('cancelled_at'),
                DateTimePicker::make('paused_until'),
                Textarea::make('meta')
                    ->columnSpanFull(),
            ]);
    }
}
