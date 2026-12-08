<?php

namespace App\Support\Dashboard\Sources;

use App\Contracts\Dashboard\MonitoringMetrics;
use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\IncidentStatus;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MonitoringIncident;
use App\Support\Dashboard\Cache\RemembersMetric;
use App\Support\Dashboard\DashboardDomain;
use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\MonitoringSnapshot;
use App\Support\Dashboard\Rows\IncidentRow;
use Carbon\CarbonImmutable;

/** İzleme ölçümleri: etkin monitörlerin anlık durum dağılımı ve açık olaylar. Çok kısa önbellek (15 sn). */
final class EloquentMonitoringMetrics implements MonitoringMetrics
{
    use RemembersMetric;

    public function snapshot(): MetricResult
    {
        return $this->remember(DashboardDomain::Monitoring, 'snapshot', null, $this->ttl(), function (): MetricResult {
            $counts = InstallationMonitor::query()->where('is_enabled', true)
                ->selectRaw('state, count(*) as total')->groupBy('state')->pluck('total', 'state');

            return MetricResult::value(new MonitoringSnapshot(
                total: (int) $counts->sum(),
                up: (int) ($counts[HealthState::Up->value] ?? 0),
                degraded: (int) ($counts[HealthState::Degraded->value] ?? 0),
                down: (int) ($counts[HealthState::Down->value] ?? 0),
                stale: (int) ($counts[HealthState::Stale->value] ?? 0),
                flapping: (int) ($counts[HealthState::Flapping->value] ?? 0),
                maintenance: (int) ($counts[HealthState::Maintenance->value] ?? 0),
                paused: InstallationMonitor::query()->where('is_enabled', false)->count(),
                pending: (int) ($counts[HealthState::Pending->value] ?? 0),
            ));
        });
    }

    public function incidents(int $limit): MetricResult
    {
        return $this->remember(DashboardDomain::Monitoring, 'incidents:'.$limit, null, $this->ttl(), function () use ($limit): MetricResult {
            $rows = MonitoringIncident::query()
                ->whereIn('status', [IncidentStatus::Open->value, IncidentStatus::Acknowledged->value])
                ->select(['id', 'public_id', 'monitor_id', 'component_id', 'type', 'peak_state', 'status', 'started_at'])
                ->with([
                    'monitor' => fn ($query) => $query->withTrashed()->select(['id', 'installation_id']),
                    'monitor.installation' => fn ($query) => $query->withTrashed()->select(['id', 'label', 'domain']),
                    'component' => fn ($query) => $query->select(['id', 'name']),
                ])
                ->orderByDesc('started_at')
                ->limit($limit)
                ->get()
                ->map(fn (MonitoringIncident $incident): IncidentRow => new IncidentRow(
                    $incident->public_id,
                    (string) ($incident->monitor?->installation?->label ?: $incident->monitor?->installation?->domain ?: $incident->component?->getTranslation('name', app()->getLocale(), true)),
                    $incident->peak_state->value,
                    $incident->status->value,
                    CarbonImmutable::instance($incident->started_at),
                ))
                ->all();

            return $rows === [] ? MetricResult::empty() : MetricResult::value($rows);
        });
    }

    public function staleHeartbeatCount(): MetricResult
    {
        return $this->remember(DashboardDomain::Monitoring, 'stale', null, $this->ttl(), fn (): MetricResult => MetricResult::value(
            InstallationMonitor::query()->where('is_enabled', true)->where('state', HealthState::Stale->value)->count(),
        ));
    }

    private function ttl(): int
    {
        return (int) config('panel.dashboard.cache_ttl.health', 15);
    }
}
