<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Support\Money;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class RevenueOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        return [
            Stat::make('Revenue today', $this->revenueSince(now()->startOfDay())),
            Stat::make('Revenue (7 days)', $this->revenueSince(now()->subDays(7))),
            Stat::make('Revenue (30 days)', $this->revenueSince(now()->subDays(30))),
        ];
    }

    private function revenueSince(Carbon $since): string
    {
        $paise = (int) Order::query()
            ->where('status', 'paid')
            ->where('placed_at', '>=', $since)
            ->sum('paid_total_paise');

        return Money::ofPaise($paise)->format();
    }
}
