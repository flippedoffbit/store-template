<?php

namespace App\Filament\Resources\PriceTiers;

use App\Filament\Resources\Concerns\RoleGatedAccess;
use App\Filament\Resources\PriceTiers\Pages\CreatePriceTier;
use App\Filament\Resources\PriceTiers\Pages\EditPriceTier;
use App\Filament\Resources\PriceTiers\Pages\ListPriceTiers;
use App\Filament\Resources\PriceTiers\Schemas\PriceTierForm;
use App\Filament\Resources\PriceTiers\Tables\PriceTiersTable;
use App\Models\PriceTier;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PriceTierResource extends Resource
{
    use RoleGatedAccess;

    protected static ?string $model = PriceTier::class;

    protected static string|UnitEnum|null $navigationGroup = 'Pricing';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return PriceTierForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PriceTiersTable::configure($table);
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
            'index' => ListPriceTiers::route('/'),
            'create' => CreatePriceTier::route('/create'),
            'edit' => EditPriceTier::route('/{record}/edit'),
        ];
    }
}
