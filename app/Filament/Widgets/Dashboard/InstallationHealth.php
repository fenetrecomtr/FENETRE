<?php

namespace App\Filament\Widgets\Dashboard;

use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Permission;
use App\Contracts\Dashboard\MonitoringMetrics;
use App\Filament\Widgets\Dashboard\Support\WidgetState;
use App\Livewire\Dashboard\Concerns\HasDashboardPlacement;
use App\Livewire\Dashboard\Concerns\RefreshesOnDomainChange;
use App\Support\Dashboard\DashboardDomain;
use App\Support\Dashboard\MonitoringSnapshot;
use Filament\Widgets\Widget;

/**
 * Kurulum durumu: izlenen kurulumların anlık dağılımı (Tümü, Çalışıyor, Yavaşlayan, Kapalı, Bayat, Dalgalı) ve
 * sinyali gecikmiş (bayat) kurulum sayısı. Her hücre rengin yanında sayı ve metin etiketi taşır.
 */
class InstallationHealth extends Widget
{
    use AuthorizesWidgetByPermission;
    use HasDashboardPlacement;
    use RefreshesOnDomainChange;

    protected static ?int $sort = 20;

    protected string $view = 'filament.dashboard.installation-health';

    protected int|string|array $columnSpan = 'full';

    protected static function requiredPermission(): Permission
    {
        return Permission::MonitoringView;
    }

    protected function refreshDomains(): array
    {
        return [DashboardDomain::Monitoring];
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $result = app(MonitoringMetrics::class)->snapshot();
        $snapshot = $result->valueOr(null);
        $state = $snapshot instanceof MonitoringSnapshot && $snapshot->total === 0 ? WidgetState::Empty : WidgetState::of($result);
        $stale = app(MonitoringMetrics::class)->staleHeartbeatCount()->valueOr(null);

        $cells = [
            ['key' => 'total', 'dot' => 'bg-gray-400'],
            ['key' => 'up', 'dot' => 'bg-success-500'],
            ['key' => 'degraded', 'dot' => 'bg-warning-500'],
            ['key' => 'down', 'dot' => 'bg-danger-500'],
            ['key' => 'stale', 'dot' => 'bg-gray-300 dark:bg-gray-600'],
            ['key' => 'flapping', 'dot' => 'bg-info-500'],
        ];

        return [
            'state' => $state,
            'asOf' => $result->asOf,
            'staleHeartbeats' => $stale,
            'cells' => array_map(fn (array $cell): array => [
                'key' => $cell['key'],
                'dot' => $cell['dot'],
                'label' => __('dashboard_widgets.installations.'.$cell['key']),
                'value' => $snapshot instanceof MonitoringSnapshot ? $snapshot->{$cell['key']} : null,
            ], $cells),
        ];
    }
}
