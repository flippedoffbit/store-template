<?php

namespace App\Filament\Widgets;

use App\Models\PaymentGateway;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class GatewaySuccessRateWidget extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Gateway success rate (last 30 days)')
            ->query(PaymentGateway::query())
            ->paginated(false)
            ->columns([
                TextColumn::make('code'),
                TextColumn::make('paid_count')
                    ->label('Paid')
                    ->state(fn (PaymentGateway $record) => $record->payments()
                        ->where('state', 'paid')
                        ->where('created_at', '>=', now()->subDays(30))
                        ->count()),
                TextColumn::make('failed_count')
                    ->label('Failed')
                    ->state(fn (PaymentGateway $record) => $record->payments()
                        ->where('state', 'failed')
                        ->where('created_at', '>=', now()->subDays(30))
                        ->count()),
                TextColumn::make('success_rate')
                    ->label('Success rate')
                    ->state(function (PaymentGateway $record) {
                        $paid = $record->payments()->where('state', 'paid')->where('created_at', '>=', now()->subDays(30))->count();
                        $failed = $record->payments()->where('state', 'failed')->where('created_at', '>=', now()->subDays(30))->count();
                        $total = $paid + $failed;

                        return $total === 0 ? '—' : round(($paid / $total) * 100).'%';
                    }),
            ]);
    }
}
