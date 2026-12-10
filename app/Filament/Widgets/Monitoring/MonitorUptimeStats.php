<?php

namespace App\Filament\Widgets\Monitoring;

use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Permission;
use App\Enums\Monitoring\UptimePeriod;
use App\Filament\Resources\Monitoring\Support\MonitorMetrics;
use App\Models\Monitoring\InstallationMonitor;
use App\Services\Monitoring\Core\ThresholdsResolver;
use Brick\Math\BigDecimal;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Model;

/**
 * Bir izleyicinin uptime özeti: 24 saat, 7 gün, 30 gün, 90 gün, SLA hedefi ile ortalama ve p95 gecikme.
 * Kapsama yetersizse (veri eksik) yüzde gizlenir; "—" ve "yetersiz veri" notu gösterilir.
 */
class MonitorUptimeStats extends StatsOverviewWidget
{
    use AuthorizesWidgetByPermission;

    protected static bool $isDiscovered = false;

    protected ?string $pollingInterval = '30s';

    protected int|array|null $columns = ['default' => 2, 'md' => 3, 'xl' => 6];

    /** Sayfanın kaydı (kaynak sayfaları widget'a `record` olarak geçirir). */
    public ?Model $record = null;

    protected static function requiredPermission(): Permission
    {
        return Permission::MonitoringView;
    }

    protected function getStats(): array
    {
        $monitor = $this->record;

        if (! $monitor instanceof InstallationMonitor) {
            return [];
        }

        $metrics = app(MonitorMetrics::class);
        $target = app(ThresholdsResolver::class)->for($monitor)->slaTarget;
        $stats = [];

        foreach ([UptimePeriod::Day, UptimePeriod::Week, UptimePeriod::Month30, UptimePeriod::Quarter] as $period) {
            $report = $metrics->uptime($monitor, $period);

            $stats[] = Stat::make($period->getLabel(), $report->percentage === null || $report->insufficientData ? '—' : $report->percentage.'%')
                ->description($report->insufficientData ? __('monitoring_panel.widgets.insufficient_data') : __('monitoring_panel.widgets.coverage', ['value' => $report->coverage ?? '0']))
                ->descriptionIcon($report->insufficientData ? Heroicon::OutlinedExclamationTriangle : Heroicon::OutlinedCheckCircle)
                ->color($report->percentage === null || $report->insufficientData ? 'gray' : (BigDecimal::of($report->percentage)->isGreaterThanOrEqualTo($target) ? 'success' : 'danger'));
        }

        $latency = $metrics->latencyStats($monitor);

        $stats[] = Stat::make(__('monitoring_panel.widgets.latency_average'), $latency['average'] === null ? '—' : $latency['average'].' ms')
            ->description(__('monitoring_panel.widgets.last_24h'))
            ->descriptionIcon(Heroicon::OutlinedClock);
        $stats[] = Stat::make(__('monitoring_panel.widgets.latency_p95'), $latency['p95'] === null ? '—' : $latency['p95'].' ms')
            ->description(__('monitoring_panel.widgets.sla_target', ['value' => MonitorMetrics::plain((string) $target)]))
            ->descriptionIcon(Heroicon::OutlinedFlag);

        return $stats;
    }
}
