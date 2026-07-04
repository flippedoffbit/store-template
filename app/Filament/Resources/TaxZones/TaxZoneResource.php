<?php

namespace App\Filament\Resources\TaxZones;

use App\Filament\Resources\Concerns\RoleGatedAccess;
use App\Filament\Resources\TaxZones\Pages\CreateTaxZone;
use App\Filament\Resources\TaxZones\Pages\EditTaxZone;
use App\Filament\Resources\TaxZones\Pages\ListTaxZones;
use App\Filament\Resources\TaxZones\Schemas\TaxZoneForm;
use App\Filament\Resources\TaxZones\Tables\TaxZonesTable;
use App\Models\TaxZone;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class TaxZoneResource extends Resource
{
    use RoleGatedAccess;

    protected static ?string $model = TaxZone::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Tax & Shipping';

    public static function form(Schema $schema): Schema
    {
        return TaxZoneForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TaxZonesTable::configure($table);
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
            'index' => ListTaxZones::route('/'),
            'create' => CreateTaxZone::route('/create'),
            'edit' => EditTaxZone::route('/{record}/edit'),
        ];
    }
}
