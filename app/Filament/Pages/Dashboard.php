<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\GatewaySuccessRateWidget;
use App\Filament\Widgets\LowStockWidget;
use App\Filament\Widgets\OrdersByStatusChart;
use App\Filament\Widgets\RevenueOverview;
use App\Filament\Widgets\StuckPaymentsWidget;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;

/**
 * Configurable dashboard. Which widgets show, in what order, and the column
 * count all come from config/filament-admin.php ('dashboard' section). A shared
 * date-range filter (when enabled) is passed to any widget that opts in via
 * Filament\Widgets\Concerns\InteractsWithPageFilters.
 */
class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    /**
     * Config key => widget class, in the order they should appear. getWidgets()
     * filters this by the per-widget boolean flags in config.
     *
     * @var array<string, class-string>
     */
    private const WIDGET_MAP = [
        'account' => AccountWidget::class,
        'revenue_overview' => RevenueOverview::class,
        'orders_by_status' => OrdersByStatusChart::class,
        'low_stock' => LowStockWidget::class,
        'stuck_payments' => StuckPaymentsWidget::class,
        'gateway_success_rate' => GatewaySuccessRateWidget::class,
        'filament_info' => FilamentInfoWidget::class,
    ];

    public function getWidgets(): array
    {
        $enabled = config('filament-admin.dashboard.widgets', []);

        return collect(self::WIDGET_MAP)
            ->filter(fn (string $class, string $key) => (bool) ($enabled[$key] ?? false))
            ->values()
            ->all();
    }

    public function getColumns(): int|array
    {
        return (int) config('filament-admin.dashboard.columns', 2);
    }

    public function filtersForm(Schema $schema): Schema
    {
        if (! config('filament-admin.dashboard.filters', true)) {
            return $schema->components([]);
        }

        return $schema->components([
            Section::make()
                ->schema([
                    DatePicker::make('startDate')
                        ->label('From')
                        ->native(false)
                        ->maxDate(fn (callable $get) => $get('endDate') ?: now()),
                    DatePicker::make('endDate')
                        ->label('To')
                        ->native(false)
                        ->minDate(fn (callable $get) => $get('startDate'))
                        ->maxDate(now()),
                ])
                ->columns(2)
                ->compact(),
        ]);
    }
}
