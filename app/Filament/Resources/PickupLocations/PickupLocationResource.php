<?php

namespace App\Filament\Resources\PickupLocations;

use App\Filament\Resources\Concerns\RoleGatedAccess;
use App\Filament\Resources\PickupLocations\Pages\CreatePickupLocation;
use App\Filament\Resources\PickupLocations\Pages\EditPickupLocation;
use App\Filament\Resources\PickupLocations\Pages\ListPickupLocations;
use App\Filament\Resources\PickupLocations\Schemas\PickupLocationForm;
use App\Filament\Resources\PickupLocations\Tables\PickupLocationsTable;
use App\Models\PickupLocation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PickupLocationResource extends Resource
{
    use RoleGatedAccess;

    protected static ?string $model = PickupLocation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Orders';

    public static function form(Schema $schema): Schema
    {
        return PickupLocationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PickupLocationsTable::configure($table);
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
            'index' => ListPickupLocations::route('/'),
            'create' => CreatePickupLocation::route('/create'),
            'edit' => EditPickupLocation::route('/{record}/edit'),
        ];
    }
}
