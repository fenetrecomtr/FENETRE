<?php

namespace App\Filament\Widgets\Support;

use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Permission;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;

/** Memnuniyet puanlarının (1-5) dağılımı. */
class ReportCsatChart extends ChartWidget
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
        return __('support_portal.reports.charts.csat');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $distribution = $this->reports()->csatDistribution($this->reportFilter());

        return [
            'datasets' => [['label' => __('support_portal.reports.charts.tickets'), 'data' => array_values($distribution), 'backgroundColor' => ['#dc2626', '#f97316', '#eab308', '#65a30d', '#16a34a']]],
            'labels' => array_map(fn (int $rating): string => trans_choice('support_portal.reports.charts.rating', $rating, ['n' => $rating]), array_keys($distribution)),
        ];
    }

    /** @return array<string, mixed> */
    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['display' => false]], 'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]];
    }
}
