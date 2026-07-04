<?php

namespace App\Filament\Resources\Coupons\RelationManagers;

use App\Enums\CouponTargetType;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Which categories/products/variants a coupon applies to — admin-configurable,
 * normal CRUD. target_id has no FK constraint (it points at different tables
 * depending on target_type), so it's a plain numeric field here.
 */
class TargetsRelationManager extends RelationManager
{
    protected static string $relationship = 'targets';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('target_type')
                    ->options(CouponTargetType::class)
                    ->required(),
                TextInput::make('target_id')
                    ->label('Target ID')
                    ->required()
                    ->numeric()
                    ->helperText('The id of the category, product, or variant record (per Target type above). Not FK-validated.'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('target_id')
            ->columns([
                TextColumn::make('target_type')
                    ->badge(),
                TextColumn::make('target_id')
                    ->numeric(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
