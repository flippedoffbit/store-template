<?php

namespace App\Filament\Resources\Subscriptions;

use App\Filament\Resources\Concerns\RoleGatedAccess;
use App\Filament\Resources\Subscriptions\Pages\EditSubscription;
use App\Filament\Resources\Subscriptions\Pages\ListSubscriptions;
use App\Filament\Resources\Subscriptions\RelationManagers\ItemsRelationManager;
use App\Filament\Resources\Subscriptions\RelationManagers\RenewalsRelationManager;
use App\Filament\Resources\Subscriptions\Schemas\SubscriptionForm;
use App\Filament\Resources\Subscriptions\Tables\SubscriptionsTable;
use App\Models\Subscription;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * `status`, `current_period_start/end`, `next_billing_at`, and
 * `cycles_completed` are mutated exclusively by SubscriptionRenewalService /
 * SubscriptionManagementService; `cancel_at_period_end` is only ever
 * flipped through SubscriptionManagementService::cancel() bookkeeping.
 * Those fields are disabled in the form (see SubscriptionForm) so this
 * remains a display screen for them, not a mutation path. Subscriptions
 * are created exclusively by SubscriptionSignupService, so there is no
 * create page.
 */
class SubscriptionResource extends Resource
{
    use RoleGatedAccess;

    protected static ?string $model = Subscription::class;

    protected static string|UnitEnum|null $navigationGroup = 'Subscriptions';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return SubscriptionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SubscriptionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
            RenewalsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSubscriptions::route('/'),
            'edit' => EditSubscription::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
