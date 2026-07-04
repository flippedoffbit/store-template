<?php

namespace App\Filament\Resources\ImportBatches;

use App\Filament\Resources\Concerns\RoleGatedAccess;
use App\Filament\Resources\ImportBatches\Pages\EditImportBatch;
use App\Filament\Resources\ImportBatches\Pages\ListImportBatches;
use App\Filament\Resources\ImportBatches\RelationManagers\StagingRowsRelationManager;
use App\Filament\Resources\ImportBatches\Schemas\ImportBatchForm;
use App\Filament\Resources\ImportBatches\Tables\ImportBatchesTable;
use App\Models\ImportBatch;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ImportBatchResource extends Resource
{
    use RoleGatedAccess;

    protected static ?string $model = ImportBatch::class;

    protected static string|UnitEnum|null $navigationGroup = 'Import';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    /**
     * Batches are only ever created by the import pipeline (a future
     * phase), never manually from the admin panel.
     */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return ImportBatchForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ImportBatchesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            StagingRowsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListImportBatches::route('/'),
            'edit' => EditImportBatch::route('/{record}/edit'),
        ];
    }
}
