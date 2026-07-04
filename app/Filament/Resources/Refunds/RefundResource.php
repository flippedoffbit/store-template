<?php

namespace App\Filament\Resources\Refunds;

use App\Filament\Resources\Concerns\RoleGatedAccess;
use App\Filament\Resources\Refunds\Pages\ListRefunds;
use App\Filament\Resources\Refunds\Pages\ViewRefund;
use App\Filament\Resources\Refunds\RelationManagers\RefundItemsRelationManager;
use App\Filament\Resources\Refunds\RelationManagers\TransitionsRelationManager;
use App\Filament\Resources\Refunds\Schemas\RefundInfolist;
use App\Filament\Resources\Refunds\Tables\RefundsTable;
use App\Models\Refund;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Refunds are created exclusively by RefundService and their `state` is
 * mutated exclusively by RefundStateMachine — view-only, mirrors
 * PaymentResource's shape (infolist instead of a form, no create/edit
 * pages).
 */
class RefundResource extends Resource
{
    use RoleGatedAccess;

    protected static ?string $model = Refund::class;

    protected static string|UnitEnum|null $navigationGroup = 'Payments';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function infolist(Schema $schema): Schema
    {
        return RefundInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RefundsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            TransitionsRelationManager::class,
            RefundItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRefunds::route('/'),
            'view' => ViewRefund::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }
}
