<?php

namespace App\Filament\Widgets\Monitoring;

use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Permission;
use App\Enums\Monitoring\HealthState;
use App\Filament\Resources\Monitoring\Monitors\MonitorResource;
use App\Models\Monitoring\InstallationMonitor;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;

/**
 * İzleyici listesinin üstündeki durum şeridi: Tümü, Çalışıyor, Yavaşlayan, Kapalı, Bayat, Dalgalı sayıları.
 * Her hücre ilgili liste sekmesine bağlanır. Kontrol paneline kaydı ayrı bir görevdir (otomatik keşif kapalı).
 */
class MonitoringStatusStrip extends Widget
{
    use AuthorizesWidgetByPermission;

    protected static bool $isDiscovered = false;

    protected string $view = 'filament.monitoring.status-strip';

    protected int|string|array $columnSpan = 'full';

    protected static function requiredPermission(): Permission
    {
        return Permission::MonitoringView;
    }

    /**
     * Şerit hücreleri: anahtar, etiket, sayı, nokta sınıfı ve bağlantı.
     *
     * @return list<array{key: string, label: string, count: int, dot: string, url: string, icon: Heroicon}>
     */
    public function cells(): array
    {
        $counts = InstallationMonitor::query()->toBase()
            ->selectRaw('state, COUNT(*) AS total')
            ->groupBy('state')
            ->pluck('total', 'state');

        $cells = [[
            'key' => 'all',
            'label' => __('monitoring_panel.monitors.tabs.all'),
            'count' => (int) $counts->sum(),
            'dot' => 'bg-gray-400',
            'url' => MonitorResource::getUrl('index'),
            'icon' => Heroicon::OutlinedSquares2x2,
        ]];

        foreach (HealthState::cases() as $state) {
            if (! $state->countsInStrip()) {
                continue;
            }

            $cells[] = [
                'key' => $state->value,
                'label' => $state->getLabel(),
                'count' => (int) ($counts[$state->value] ?? 0),
                'dot' => $state->dotClass(),
                'url' => MonitorResource::getUrl('index', ['tab' => $state->value]),
                'icon' => $state->getIcon(),
            ];
        }

        return $cells;
    }
}
