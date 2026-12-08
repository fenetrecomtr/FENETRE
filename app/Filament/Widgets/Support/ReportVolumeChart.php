<?php

namespace App\Filament\Widgets\Support;

use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Permission;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;

/** Günlük açılan ve çözülen talep sayısı. */
class ReportVolumeChart extends ChartWidget
{
    use AuthorizesWidgetByPermission;
    use ReportFilterAccess;

    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 2];

    protected ?string $maxHeight = '280px';

    protected static function requiredPermission(): Permission
    {
        return Permission::SupportReportsView;
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('support_portal.reports.charts.volume');
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $series = $this->reports()->volumeSeries($this->reportFilter());

        return [
            'datasets' => [
                ['label' => __('support_portal.reports.charts.created'), 'data' => array_column($series, 'created'), 'borderColor' => '#2563eb', 'backgroundColor' => '#2563eb', 'tension' => 0.25],
                ['label' => __('support_portal.reports.charts.resolved'), 'data' => array_column($series, 'resolved'), 'borderColor' => '#16a34a', 'backgroundColor' => '#16a34a', 'tension' => 0.25],
            ],
            'labels' => array_map(fn (array $point): string => CarbonImmutable::parse($point['date'])->isoFormat('D MMM'), $series),
        ];
    }

    /** @return array<string, mixed> */
    protected function getOptions(): array
    {
        return ['scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]];
    }
}
