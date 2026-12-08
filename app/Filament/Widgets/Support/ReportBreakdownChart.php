<?php

namespace App\Filament\Widgets\Support;

use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Permission;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;

/** Açılan taleplerin bir boyuta göre dağılımı için ortak yatay çubuk grafik; alt sınıflar boyutu seçer. */
abstract class ReportBreakdownChart extends ChartWidget
{
    use AuthorizesWidgetByPermission;
    use ReportFilterAccess;

    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 1];

    protected ?string $maxHeight = '260px';

    /** @return 'queue'|'category'|'channel'|'tag' */
    abstract protected function dimension(): string;

    protected static function requiredPermission(): Permission
    {
        return Permission::SupportReportsView;
    }

    public function getHeading(): string|Htmlable|null
    {
        return match ($this->dimension()) {
            'queue' => __('support_portal.reports.charts.by_queue'),
            'category' => __('support_portal.reports.charts.by_category'),
            'channel' => __('support_portal.reports.charts.by_channel'),
            'tag' => __('support_portal.reports.charts.by_tag'),
        };
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $rows = array_slice($this->reports()->breakdown($this->reportFilter(), $this->dimension()), 0, 10);

        return [
            'datasets' => [['label' => __('support_portal.reports.charts.tickets'), 'data' => array_column($rows, 'count'), 'backgroundColor' => '#2563eb']],
            'labels' => array_column($rows, 'label'),
        ];
    }

    /** @return array<string, mixed> */
    protected function getOptions(): array
    {
        return ['indexAxis' => 'y', 'plugins' => ['legend' => ['display' => false]], 'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]];
    }
}
