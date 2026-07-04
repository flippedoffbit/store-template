<?php

namespace App\Filament\Resources\ImportBatches\Schemas;

use App\Enums\ImportBatchStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

/**
 * Import batches are produced by the (future) import pipeline, not typed
 * in by an admin — every field here is disabled so this form only ever
 * serves as a read-only detail view of a batch's progress.
 */
class ImportBatchForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('import_source_id')
                    ->relationship('importSource', 'name')
                    ->disabled(),
                Select::make('status')
                    ->options(ImportBatchStatus::class)
                    ->disabled(),
                TextInput::make('total_rows')
                    ->numeric()
                    ->disabled(),
                TextInput::make('staged_count')
                    ->numeric()
                    ->disabled(),
                TextInput::make('approved_count')
                    ->numeric()
                    ->disabled(),
                TextInput::make('rejected_count')
                    ->numeric()
                    ->disabled(),
                DateTimePicker::make('started_at')
                    ->disabled(),
                DateTimePicker::make('finished_at')
                    ->disabled(),
                Select::make('actor_id')
                    ->relationship('actor', 'name')
                    ->disabled(),
                Textarea::make('error')
                    ->disabled()
                    ->columnSpanFull(),
            ]);
    }
}
