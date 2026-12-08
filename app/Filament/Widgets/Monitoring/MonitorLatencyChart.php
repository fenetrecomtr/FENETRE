<?php

namespace App\Filament\Widgets\Monitoring;

use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Permission;
use App\Filament\Resources\Monitoring\Support\MonitorMetrics;
use App\Models\Monitoring\InstallationMonitor;
use App\Services\Monitoring\Core\ThresholdsResolver;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/** Gecikme grafiği: seçilebilir aralık, eşik çizgisi ve başarısız denetim işaretleri. */
class MonitorLatencyChart extends ChartWidget
{
    use AuthorizesWidgetByPermission;

    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = '20s';

    protected ?string $maxHeight = '280px';

    public ?string $filter = '24h';

    /** Sayfanın kaydı (kaynak sayfaları widget'a `record` olarak geçirir). */
    public ?Model $record = null;

    protected static function requiredPermission(): Permission
    {
        return Permission::MonitoringView;
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('monitoring_panel.widgets.latency_heading');
    }

    /** @return array<string, string> */
    protected function getFilters(): array
    {
        return collect(MonitorMetrics::RANGES)->mapWithKeys(fn (string $range): array => [$range => __('monitoring_panel.ranges.'.$range)])->all();
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $monitor = $this->record;

        if (! $monitor instanceof InstallationMonitor) {
            return ['datasets' => [], 'labels' => []];
        }

        $series = app(MonitorMetrics::class)->latencySeries($monitor, (string) $this->filter);
        $threshold = app(ThresholdsResolver::class)->for($monitor)->degradedLatencyMs;

        return [
            'labels' => $series['labels'],
            'datasets' => [
                [
                    'label' => __('monitoring_panel.widgets.latency_dataset'),
                    'data' => $series['latency'],
                    'borderColor' => '#0ea5e9',
                    'backgroundColor' => 'rgba(14, 165, 233, 0.12)',
                    'fill' => true,
                    'tension' => 0.25,
                    'pointRadius' => 0,
                    'spanGaps' => true,
                ],
                [
                    'label' => __('monitoring_panel.widgets.failure_dataset'),
                    'data' => $series['failures'],
                    'borderColor' => '#ef4444',
                    'backgroundColor' => '#ef4444',
                    'showLine' => false,
                    'pointStyle' => 'crossRot',
                    'pointRadius' => 6,
                ],
                [
                    'label' => __('monitoring_panel.widgets.threshold_dataset', ['value' => $threshold]),
                    'data' => array_fill(0, count($series['labels']), $threshold),
                    'borderColor' => '#f59e0b',
                    'borderDash' => [6, 4],
                    'pointRadius' => 0,
                    'fill' => false,
                ],
            ],
        ];
    }

    /** @return array<string, mixed> */
    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => ['beginAtZero' => true, 'title' => ['display' => true, 'text' => 'ms']],
                'x' => ['ticks' => ['maxTicksLimit' => 8]],
            ],
            'plugins' => ['legend' => ['display' => true, 'position' => 'bottom']],
        ];
    }
}
