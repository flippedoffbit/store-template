<?php

namespace App\Filament\Resources\TaxRateOverrides;

use App\Filament\Resources\Concerns\RoleGatedAccess;
use App\Filament\Resources\TaxRateOverrides\Pages\CreateTaxRateOverride;
use App\Filament\Resources\TaxRateOverrides\Pages\EditTaxRateOverride;
use App\Filament\Resources\TaxRateOverrides\Pages\ListTaxRateOverrides;
use App\Filament\Resources\TaxRateOverrides\Schemas\TaxRateOverrideForm;
use App\Filament\Resources\TaxRateOverrides\Tables\TaxRateOverridesTable;
use App\Models\TaxRateOverride;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class TaxRateOverrideResource extends Resource
{
    use RoleGatedAccess;

    protected static ?string $model = TaxRateOverride::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Tax & Shipping';

    public static function form(Schema $schema): Schema
    {
        return TaxRateOverrideForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TaxRateOverridesTable::configure($table);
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
            'index' => ListTaxRateOverrides::route('/'),
            'create' => CreateTaxRateOverride::route('/create'),
            'edit' => EditTaxRateOverride::route('/{record}/edit'),
        ];
    }
}
