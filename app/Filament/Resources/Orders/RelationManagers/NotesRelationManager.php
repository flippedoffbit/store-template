<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Enums\OrderNoteType;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Unlike other order sub-resources, a note is exactly the kind of thing an
 * admin should freely add — so creation uses the normal Filament flow,
 * with author_id/is_system/created_at defaulted via mutateFormDataUsing
 * rather than exposed as form fields.
 */
class NotesRelationManager extends RelationManager
{
    protected static string $relationship = 'notes';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('type')
                    ->options(OrderNoteType::class)
                    ->default(OrderNoteType::Private)
                    ->required(),
                Textarea::make('note')
                    ->required()
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('note')
            ->columns([
                TextColumn::make('type')
                    ->badge(),
                TextColumn::make('note')
                    ->wrap()
                    ->searchable(),
                TextColumn::make('author.name')
                    ->label('Author'),
                TextColumn::make('is_system')
                    ->label('System')
                    ->badge(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['author_id'] = auth()->id();
                        $data['is_system'] = false;
                        $data['created_at'] = now();

                        return $data;
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                //
            ]);
    }
}
