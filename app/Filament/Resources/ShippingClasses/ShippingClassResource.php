<?php

namespace App\Filament\Resources\ShippingClasses;

use App\Filament\Resources\Concerns\RoleGatedAccess;
use App\Filament\Resources\ShippingClasses\Pages\CreateShippingClass;
use App\Filament\Resources\ShippingClasses\Pages\EditShippingClass;
use App\Filament\Resources\ShippingClasses\Pages\ListShippingClasses;
use App\Filament\Resources\ShippingClasses\Schemas\ShippingClassForm;
use App\Filament\Resources\ShippingClasses\Tables\ShippingClassesTable;
use App\Models\ShippingClass;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ShippingClassResource extends Resource
{
    use RoleGatedAccess;

    protected static ?string $model = ShippingClass::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Tax & Shipping';

    public static function form(Schema $schema): Schema
    {
        return ShippingClassForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ShippingClassesTable::configure($table);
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
            'index' => ListShippingClasses::route('/'),
            'create' => CreateShippingClass::route('/create'),
            'edit' => EditShippingClass::route('/{record}/edit'),
        ];
    }
}
