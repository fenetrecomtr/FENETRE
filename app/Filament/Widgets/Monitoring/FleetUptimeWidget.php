<?php

namespace App\Filament\Widgets\Monitoring;

use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Permission;
use App\Enums\Monitoring\RollupGranularity;
use App\Filament\Resources\Monitoring\Monitors\MonitorResource;
use App\Filament\Resources\Monitoring\Support\MonitorMetrics;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\Rollup;
use Filament\Widgets\Widget;

/**
 * Tüm kurulumların son 30 günlük ortalama uptime'ı ve en düşük uptime'lı 5 kurulum (saatlik özetlerden).
 * Kontrol paneline kaydı ayrı bir görevdir (otomatik keşif kapalı).
 */
class FleetUptimeWidget extends Widget
{
    use AuthorizesWidgetByPermission;

    /** Listelenen en kötü kurulum sayısı. */
    private const WORST_COUNT = 5;

    protected static bool $isDiscovered = false;

    protected string $view = 'filament.monitoring.fleet-uptime';

    protected int|string|array $columnSpan = ['default' => 1, 'md' => 6, 'xl' => 6];

    protected static function requiredPermission(): Permission
    {
        return Permission::MonitoringView;
    }

    /**
     * @return array{average: ?string, worst: list<array{label: string, url: string, uptime: string}>}
     */
    public function summary(): array
    {
        $rows = Rollup::query()
            ->toBase()
            ->where('granularity', RollupGranularity::Hour)
            ->where('bucket_start', '>=', now()->subDays(30))
            ->whereIn('monitor_id', InstallationMonitor::query()->select('id'))
            ->groupBy('monitor_id')
            ->selectRaw('monitor_id, SUM(ok_count + slow_count) AS good, SUM(ok_count + slow_count + failed_count) AS measured')
            ->havingRaw('SUM(ok_count + slow_count + failed_count) > 0')
            ->get();

        if ($rows->isEmpty()) {
            return ['average' => null, 'worst' => []];
        }

        $worst = $rows
            ->sortBy(fn (object $row): float => (int) $row->good / (int) $row->measured)
            ->take(self::WORST_COUNT);

        $monitors = InstallationMonitor::query()->with('installation')->whereKey($worst->pluck('monitor_id'))->get()->keyBy('id');

        return [
            'average' => MonitorMetrics::percentage((int) $rows->sum('good'), (int) $rows->sum('measured')),
            'worst' => array_values($worst->map(fn (object $row): array => [
                'label' => $monitors[$row->monitor_id]->installation->label,
                'url' => MonitorResource::getUrl('view', ['record' => $monitors[$row->monitor_id]]),
                'uptime' => MonitorMetrics::percentage((int) $row->good, (int) $row->measured),
            ])->all()),
        ];
    }
}
