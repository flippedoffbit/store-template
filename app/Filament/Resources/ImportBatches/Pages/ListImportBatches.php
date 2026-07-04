<?php

namespace App\Filament\Resources\ImportBatches\Pages;

use App\Domain\Imports\Services\ImportBatchProcessingService;
use App\Filament\Resources\ImportBatches\ImportBatchResource;
use App\Models\ImportSource;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListImportBatches extends ListRecords
{
    protected static string $resource = ImportBatchResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('runImport')
                ->label('Run import')
                ->icon('heroicon-o-play')
                ->form([
                    Select::make('import_source_id')
                        ->label('Import source')
                        ->options(ImportSource::query()->where('is_active', true)->pluck('name', 'id'))
                        ->required(),
                ])
                ->action(function (array $data) {
                    $source = ImportSource::findOrFail($data['import_source_id']);
                    $batch = app(ImportBatchProcessingService::class)->run($source, auth()->id());

                    Notification::make()
                        ->title("Batch #{$batch->id}: {$batch->status->value}, {$batch->staged_count} staged")
                        ->success()
                        ->send();
                }),
        ];
    }
}
