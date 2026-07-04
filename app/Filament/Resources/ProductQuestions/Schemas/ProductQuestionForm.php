<?php

namespace App\Filament\Resources\ProductQuestions\Schemas;

use App\Models\ProductQuestion;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class ProductQuestionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('product_id')
                    ->relationship('product', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->disabled(fn (string $operation) => $operation === 'edit')
                    ->dehydrated(),
                Select::make('user_id')
                    ->label('Asked by')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload()
                    ->disabled(fn (string $operation) => $operation === 'edit')
                    ->dehydrated(),
                Textarea::make('body')
                    ->required()
                    ->columnSpanFull(),
                Select::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                    ])
                    ->required(),
                Placeholder::make('answer_count')
                    ->label('Answer count')
                    ->content(fn (?ProductQuestion $record) => $record?->answer_count ?? 0),
            ]);
    }
}
