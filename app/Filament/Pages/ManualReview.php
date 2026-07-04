<?php

namespace App\Filament\Pages;

use App\Domain\Payments\Services\ManualReviewService;
use App\Enums\PaymentState;
use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Payment;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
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
 * Payments stuck outside the normal automated flow: manual_review by
 * default, with a filter to browse the wider payment history. The only
 * place mark-paid/failed (with a mandatory reason) is exposed in the admin
 * — reuses ManualReviewService so the mandatory-reason/audit-log rule lives
 * in one place, not duplicated here. Restricted to owner/manager.
 */
class ManualReview extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|UnitEnum|null $navigationGroup = 'Payments';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    public function table(Table $table): Table
    {
        return $table
            ->query(Payment::query())
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('ulid')->searchable(),
                TextColumn::make('order.number')->label('Order')->searchable(),
                TextColumn::make('gateway_code')->searchable(),
                TextColumn::make('state')->badge()->searchable(),
                TextColumn::make('amount_paise')
                    ->label('Amount')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
                TextColumn::make('verify_attempts')->numeric()->sortable(),
                TextColumn::make('last_verified_at')->dateTime()->sortable(),
                TextColumn::make('failure_reason')->limit(60)->placeholder('-'),
            ])
            ->filters([
                Filter::make('manual_review_only')
                    ->label('Manual review only')
                    ->toggle()
                    ->default()
                    ->query(fn ($query) => $query->where('state', PaymentState::ManualReview)),
                SelectFilter::make('state')->options(PaymentState::class),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('View')
                    ->url(fn (Payment $record) => PaymentResource::getUrl('view', ['record' => $record]))
                    ->icon('heroicon-o-eye'),
                Action::make('markPaid')
                    ->label('Mark paid')
                    ->color('success')
                    ->visible(fn (Payment $record) => $this->canOverride($record))
                    ->form([
                        Textarea::make('reason')->required()->label('Reason (audit-logged)'),
                    ])
                    ->action(function (Payment $record, array $data) {
                        app(ManualReviewService::class)->markPaid($record, auth()->id(), $data['reason']);
                        Notification::make()->title('Payment marked paid')->success()->send();
                    }),
                Action::make('markFailed')
                    ->label('Mark failed')
                    ->color('danger')
                    ->visible(fn (Payment $record) => $this->canOverride($record))
                    ->form([
                        Textarea::make('reason')->required()->label('Reason (audit-logged)'),
                    ])
                    ->action(function (Payment $record, array $data) {
                        app(ManualReviewService::class)->markFailed($record, auth()->id(), $data['reason']);
                        Notification::make()->title('Payment marked failed')->success()->send();
                    }),
            ]);
    }

    private function canOverride(Payment $record): bool
    {
        if (! (auth()->user()?->hasAnyRole(['owner', 'manager']) ?? false)) {
            return false;
        }

        return ! in_array($record->state, [PaymentState::Paid, PaymentState::Failed, PaymentState::Expired], true);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }
}
