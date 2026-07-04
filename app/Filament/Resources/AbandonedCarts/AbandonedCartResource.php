<?php

namespace App\Filament\Resources\AbandonedCarts;

use App\Filament\Resources\AbandonedCarts\Pages\ListAbandonedCarts;
use App\Filament\Resources\AbandonedCarts\Pages\ViewAbandonedCart;
use App\Filament\Resources\AbandonedCarts\Schemas\AbandonedCartForm;
use App\Filament\Resources\AbandonedCarts\Tables\AbandonedCartsTable;
use App\Filament\Resources\Concerns\RoleGatedAccess;
use App\Models\AbandonedCart;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class AbandonedCartResource extends Resource
{
    use RoleGatedAccess;

    protected static ?string $model = AbandonedCart::class;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing & Coupons';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return AbandonedCartForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AbandonedCartsTable::configure($table);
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
            'index' => ListAbandonedCarts::route('/'),
            'view' => ViewAbandonedCart::route('/{record}'),
        ];
    }
}
