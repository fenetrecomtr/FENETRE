<?php

namespace App\Filament\Resources\Monitoring\Monitors\Pages;

use App\Filament\Resources\Monitoring\Monitors\Actions\MonitorActions;
use App\Filament\Resources\Monitoring\Monitors\MonitorResource;
use App\Filament\Widgets\Monitoring\MonitorLatencyChart;
use App\Filament\Widgets\Monitoring\MonitorStateTimeline;
use App\Filament\Widgets\Monitoring\MonitorUptimeStats;
use App\Models\Monitoring\InstallationMonitor;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

/** Kurulum detayı: durum, uptime, gecikme, çizelge ve ilişkili kayıtlar. */
class ViewMonitor extends ViewRecord
{
    protected static string $resource = MonitorResource::class;

    /** Detay sayfası durumu kendiliğinden tazeler (canlı akış kapalıyken de ekran güncel kalır). */
    protected ?string $pollingInterval = '30s';

    public function getTitle(): string|Htmlable
    {
        /** @var InstallationMonitor $monitor */
        $monitor = $this->getRecord();

        return $monitor->installation->label;
    }

    protected function getHeaderActions(): array
    {
        return [
            MonitorActions::checkNow(),
            MonitorActions::pause(),
            MonitorActions::resume(),
            ActionGroup::make([
                MonitorActions::putInMaintenance(),
                MonitorActions::openIncident(),
                MonitorActions::heartbeatKey(),
                MonitorActions::delete(),
                MonitorActions::restore(),
            ])->label(__('monitoring_panel.actions.more'))->button()->color('gray'),
            EditAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [MonitorUptimeStats::class, MonitorLatencyChart::class, MonitorStateTimeline::class];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }
}
