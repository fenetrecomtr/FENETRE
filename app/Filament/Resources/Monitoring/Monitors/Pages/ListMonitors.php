<?php

namespace App\Filament\Resources\Monitoring\Monitors\Pages;

use App\Auth\Permission;
use App\Enums\Monitoring\HealthState;
use App\Filament\Resources\Monitoring\Exports\MonitorExporter;
use App\Filament\Resources\Monitoring\Monitors\MonitorResource;
use App\Filament\Widgets\Monitoring\MonitoringStatusStrip;
use App\Models\Monitoring\InstallationMonitor;
use Filament\Actions\CreateAction;
use Filament\Actions\ExportAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

/** İzleyici listesi: durum şeridi ve durum sekmeleri (sayılarıyla), liste tek sorguyla sayılır. */
class ListMonitors extends ListRecords
{
    protected static string $resource = MonitorResource::class;

    /** Ana sekmeler; ikincil durumlar (bakım, duraklatılmış, beklemede) ardından gelir. */
    private const TAB_ORDER = [
        HealthState::Up, HealthState::Degraded, HealthState::Down, HealthState::Stale, HealthState::Flapping,
        HealthState::Maintenance, HealthState::Paused, HealthState::Pending,
    ];

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()->exporter(MonitorExporter::class)->authorize(Permission::MonitoringExport),
            CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [MonitoringStatusStrip::class];
    }

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        $counts = InstallationMonitor::query()->toBase()
            ->selectRaw('state, COUNT(*) AS total')
            ->groupBy('state')
            ->pluck('total', 'state');

        $tabs = ['all' => Tab::make(__('monitoring_panel.monitors.tabs.all'))->badge((int) $counts->sum())];

        foreach (self::TAB_ORDER as $state) {
            $tabs[$state->value] = Tab::make($state->getLabel())
                ->icon($state->getIcon())
                ->badge((int) ($counts[$state->value] ?? 0))
                ->badgeColor($state->getColor())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('state', $state));
        }

        return $tabs;
    }
}
