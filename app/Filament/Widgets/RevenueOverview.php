<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Support\Money;
use Carbon\Carbon;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class RevenueOverview extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        [$start, $end] = $this->dateRange();

        // When the dashboard date filter is active, report on that window;
        // otherwise fall back to the rolling today / 7 / 30 day snapshot.
        if ($start || $end) {
            $paid = $this->paidQuery($start, $end);

            $revenue = (int) (clone $paid)->sum('paid_total_paise');
            $count = (clone $paid)->count();
            $avg = $count > 0 ? intdiv($revenue, $count) : 0;

            return [
                Stat::make('Revenue (selected range)', Money::ofPaise($revenue)->format()),
                Stat::make('Paid orders', number_format($count)),
                Stat::make('Average order value', Money::ofPaise($avg)->format()),
            ];
        }

        return [
            Stat::make('Revenue today', $this->revenueSince(now()->startOfDay())),
            Stat::make('Revenue (7 days)', $this->revenueSince(now()->subDays(7))),
            Stat::make('Revenue (30 days)', $this->revenueSince(now()->subDays(30))),
        ];
    }

    private function revenueSince(Carbon $since): string
    {
        $paise = (int) $this->paidQuery($since, null)->sum('paid_total_paise');

        return Money::ofPaise($paise)->format();
    }

    /**
     * @return Builder<Order>
     */
    private function paidQuery(?Carbon $start, ?Carbon $end): Builder
    {
        $query = Order::query()->where('status', 'paid');

        if ($start) {
            $query->where('placed_at', '>=', $start);
        }

        if ($end) {
            $query->where('placed_at', '<=', $end);
        }

        return $query;
    }

    /**
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    private function dateRange(): array
    {
        $start = ($v = $this->pageFilters['startDate'] ?? null) ? Carbon::parse($v)->startOfDay() : null;
        $end = ($v = $this->pageFilters['endDate'] ?? null) ? Carbon::parse($v)->endOfDay() : null;

        return [$start, $end];
    }
}
