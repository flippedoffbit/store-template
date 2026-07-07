<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class OrdersByStatusChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 2;

    protected ?string $heading = 'Orders by status';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $query = Order::query();

        // Honour the shared dashboard date filter when present.
        if ($start = $this->pageFilters['startDate'] ?? null) {
            $query->where('placed_at', '>=', Carbon::parse($start)->startOfDay());
        }

        if ($end = $this->pageFilters['endDate'] ?? null) {
            $query->where('placed_at', '<=', Carbon::parse($end)->endOfDay());
        }

        $counts = $query
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statuses = OrderStatus::cases();

        return [
            'datasets' => [
                [
                    'label' => 'Orders',
                    'data' => collect($statuses)->map(fn (OrderStatus $status) => $counts[$status->value] ?? 0)->all(),
                ],
            ],
            'labels' => collect($statuses)->map(fn (OrderStatus $status) => ucfirst(str_replace('_', ' ', $status->value)))->all(),
        ];
    }
}
