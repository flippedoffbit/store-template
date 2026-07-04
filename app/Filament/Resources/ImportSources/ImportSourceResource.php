<?php

namespace App\Filament\Resources\ImportSources;

use App\Filament\Resources\Concerns\RoleGatedAccess;
use App\Filament\Resources\ImportSources\Pages\CreateImportSource;
use App\Filament\Resources\ImportSources\Pages\EditImportSource;
use App\Filament\Resources\ImportSources\Pages\ListImportSources;
use App\Filament\Resources\ImportSources\Schemas\ImportSourceForm;
use App\Filament\Resources\ImportSources\Tables\ImportSourcesTable;
use App\Models\ImportSource;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ImportSourceResource extends Resource
{
    use RoleGatedAccess;

    protected static ?string $model = ImportSource::class;

    protected static string|UnitEnum|null $navigationGroup = 'Import';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowDownTray;

    public static function form(Schema $schema): Schema
    {
        return ImportSourceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ImportSourcesTable::configure($table);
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
            'index' => ListImportSources::route('/'),
            'create' => CreateImportSource::route('/create'),
            'edit' => EditImportSource::route('/{record}/edit'),
        ];
    }
}
