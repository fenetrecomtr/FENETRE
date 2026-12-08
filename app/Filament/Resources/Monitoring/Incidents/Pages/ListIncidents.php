<?php

namespace App\Filament\Resources\Monitoring\Incidents\Pages;

use App\Enums\Monitoring\IncidentStatus;
use App\Filament\Resources\Monitoring\Incidents\IncidentResource;
use App\Models\Monitoring\MonitoringIncident;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

/** Olay listesi: Açık / Kabul Edilen / Çözülen / Tümü sekmeleri (sayılarıyla). */
class ListIncidents extends ListRecords
{
    protected static string $resource = IncidentResource::class;

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        $counts = MonitoringIncident::query()->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(status = ?) as open', [IncidentStatus::Open->value])
            ->selectRaw('SUM(status = ?) as acknowledged', [IncidentStatus::Acknowledged->value])
            ->selectRaw('SUM(status = ?) as resolved', [IncidentStatus::Resolved->value])
            ->first();

        $tab = fn (string $key, int $count, ?IncidentStatus $status): Tab => Tab::make(__('monitoring_panel.incidents.tabs.'.$key))
            ->badge($count)
            ->modifyQueryUsing(fn (Builder $query): Builder => $status === null ? $query : $query->where('status', $status));

        return [
            'open' => $tab('open', (int) $counts->open, IncidentStatus::Open),
            'acknowledged' => $tab('acknowledged', (int) $counts->acknowledged, IncidentStatus::Acknowledged),
            'resolved' => $tab('resolved', (int) $counts->resolved, IncidentStatus::Resolved),
            'all' => $tab('all', (int) $counts->total, null),
        ];
    }
}
