<?php

namespace App\Filament\Pages;

use App\Enums\PaymentState;
use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Widgets\GatewaySuccessRateWidget;
use App\Models\Payment;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Artisan;
use UnitEnum;

/**
 * Visibility into what `payments:reconcile` (see
 * app/Console/Commands/ReconcilePayments.php) is doing automatically every
 * five minutes, plus a manual trigger for the same command.
 */
class ReconciliationDashboard extends Page implements HasTable
{
    use InteractsWithTable;

    /** Mirrors ReconcilePayments::STALE_AFTER_MINUTES. */
    private const STALE_AFTER_MINUTES = 15;

    protected static string|UnitEnum|null $navigationGroup = 'Payments';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('runReconciliation')
                ->label('Run reconciliation now')
                ->requiresConfirmation()
                ->action(function () {
                    Artisan::call('payments:reconcile');

                    Notification::make()
                        ->title('Reconciliation run complete')
                        ->body(trim(Artisan::output()))
                        ->success()
                        ->send();
                }),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [GatewaySuccessRateWidget::class];
    }

    public function table(Table $table): Table
    {
        $threshold = now()->subMinutes(self::STALE_AFTER_MINUTES);

        return $table
            ->heading('Stuck payments')
            ->query(
                Payment::query()
                    ->whereIn('state', [PaymentState::Processing, PaymentState::Verifying])
                    ->where(function ($query) use ($threshold) {
                        $query->whereNull('last_verified_at')->orWhere('last_verified_at', '<', $threshold);
                    })
            )
            ->defaultSort('last_verified_at')
            ->columns([
                TextColumn::make('ulid')->searchable(),
                TextColumn::make('order.number')->label('Order')->searchable(),
                TextColumn::make('gateway_code')->searchable(),
                TextColumn::make('state')->badge(),
                TextColumn::make('amount_paise')
                    ->label('Amount')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
                TextColumn::make('verify_attempts')->numeric()->sortable(),
                TextColumn::make('last_verified_at')->dateTime()->sortable()->placeholder('never'),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('View')
                    ->icon('heroicon-o-eye')
                    ->url(fn (Payment $record) => PaymentResource::getUrl('view', ['record' => $record])),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }
}
