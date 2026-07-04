<?php

namespace App\Filament\Resources\Payments;

use App\Filament\Resources\Concerns\RoleGatedAccess;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Payments\Pages\ViewPayment;
use App\Filament\Resources\Payments\RelationManagers\CallbacksRelationManager;
use App\Filament\Resources\Payments\RelationManagers\TransitionsRelationManager;
use App\Filament\Resources\Payments\Schemas\PaymentInfolist;
use App\Filament\Resources\Payments\Tables\PaymentsTable;
use App\Models\Payment;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Payments are created exclusively by PaymentInitiationService and their
 * `state` is mutated exclusively by PaymentStateMachine — a raw Eloquent
 * update from a Filament form would silently corrupt the transition log.
 * This resource is therefore view-only: no create/edit pages, the "form"
 * experience is an infolist. Manual review actions live on a separate,
 * bespoke "Manual Review" page owned by the orchestrator, not here.
 */
class PaymentResource extends Resource
{
    use RoleGatedAccess;

    protected static ?string $model = Payment::class;

    protected static string|UnitEnum|null $navigationGroup = 'Payments';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function infolist(Schema $schema): Schema
    {
        return PaymentInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PaymentsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            TransitionsRelationManager::class,
            CallbacksRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPayments::route('/'),
            'view' => ViewPayment::route('/{record}'),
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
