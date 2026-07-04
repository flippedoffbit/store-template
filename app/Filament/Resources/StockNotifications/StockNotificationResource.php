<?php

namespace App\Filament\Resources\StockNotifications;

use App\Filament\Resources\Concerns\RoleGatedAccess;
use App\Filament\Resources\StockNotifications\Pages\ListStockNotifications;
use App\Filament\Resources\StockNotifications\Pages\ViewStockNotification;
use App\Filament\Resources\StockNotifications\Schemas\StockNotificationForm;
use App\Filament\Resources\StockNotifications\Tables\StockNotificationsTable;
use App\Models\StockNotification;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Waitlist entries originate from the storefront "notify me" form
 * (ProductVariantPicker::subscribeToStock) — never admin-authored.
 */
class StockNotificationResource extends Resource
{
    use RoleGatedAccess;

    protected static ?string $model = StockNotification::class;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing & Coupons';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBell;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return StockNotificationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StockNotificationsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStockNotifications::route('/'),
            'view' => ViewStockNotification::route('/{record}'),
        ];
    }
}
