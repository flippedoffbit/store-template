<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Widgets\ChartWidget;

class OrdersByStatusChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Orders by status';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $counts = Order::query()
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
