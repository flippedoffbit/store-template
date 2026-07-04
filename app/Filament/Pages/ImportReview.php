<?php

namespace App\Filament\Pages;

use App\Domain\Imports\Services\ImportApprovalService;
use App\Enums\ImportStagingStatus;
use App\Models\ImportStaging;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * The "diff/edit/approve/bulk/duplicate-detect" review queue for staged
 * import rows — StagingRowsRelationManager stays a read-only glance from
 * the batch view; all real actions live here so they exist in one place.
 */
class ImportReview extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|UnitEnum|null $navigationGroup = 'Import';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentMagnifyingGlass;

    public function table(Table $table): Table
    {
        return $table
            ->query(ImportStaging::query())
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('importBatch.id')->label('Batch')->sortable(),
                TextColumn::make('source_sku')->searchable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('computed_price_paise')
                    ->label('Computed price')
                    ->formatStateUsing(fn (?Money $state) => $state?->format()),
                TextColumn::make('duplicateOfProduct.name')
                    ->label('Duplicate of')
                    ->placeholder('-'),
                TextColumn::make('validation_errors')->limit(40)->placeholder('-'),
            ])
            ->filters([
                Filter::make('pending_only')
                    ->label('Pending only')
                    ->toggle()
                    ->default()
                    ->query(fn ($query) => $query->where('status', ImportStagingStatus::Pending)),
                SelectFilter::make('status')->options(ImportStagingStatus::class),
                SelectFilter::make('import_batch_id')
                    ->label('Batch')
                    ->relationship('importBatch', 'id'),
            ])
            ->recordActions([
                Action::make('diff')
                    ->label('Diff')
                    ->icon('heroicon-o-eye')
                    ->modalContent(fn (ImportStaging $record) => view('filament.imports.diff', ['record' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close'),
                Action::make('edit')
                    ->label('Edit')
                    ->fillForm(fn (ImportStaging $record) => $record->normalized ?? [])
                    ->form([
                        TextInput::make('name')->required(),
                        Textarea::make('description'),
                        TextInput::make('sku')->required(),
                        TextInput::make('source_price')->label('Source price')->required(),
                    ])
                    ->action(function (ImportStaging $record, array $data) {
                        app(ImportApprovalService::class)->updateNormalized($record, $data, auth()->id());
                        Notification::make()->title('Row updated')->success()->send();
                    }),
                Action::make('approve')
                    ->label('Approve')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (ImportStaging $record) => $record->status !== ImportStagingStatus::Imported)
                    ->action(function (ImportStaging $record) {
                        app(ImportApprovalService::class)->approve($record);
                        Notification::make()->title('Product imported')->success()->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (ImportStaging $record) => $record->status !== ImportStagingStatus::Imported)
                    ->action(function (ImportStaging $record) {
                        app(ImportApprovalService::class)->reject($record);
                        Notification::make()->title('Row rejected')->success()->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulkApprove')
                        ->label('Approve selected')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(function ($records) {
                            $service = app(ImportApprovalService::class);

                            foreach ($records as $record) {
                                if ($record->status === ImportStagingStatus::Pending) {
                                    $service->approve($record);
                                }
                            }

                            Notification::make()->title('Selected rows approved')->success()->send();
                        }),
                    BulkAction::make('bulkReject')
                        ->label('Reject selected')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(function ($records) {
                            $service = app(ImportApprovalService::class);

                            foreach ($records as $record) {
                                if ($record->status === ImportStagingStatus::Pending) {
                                    $service->reject($record);
                                }
                            }

                            Notification::make()->title('Selected rows rejected')->success()->send();
                        }),
                ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }
}
