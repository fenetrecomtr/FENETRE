<?php

namespace App\Filament\Widgets\Monitoring;

use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Permission;
use App\Enums\Monitoring\IncidentStatus;
use App\Filament\Resources\Monitoring\Incidents\IncidentResource;
use App\Models\Monitoring\MonitoringIncident;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;

/** En eski başlayan açık/kabul edilmiş 5 olay, geçen süreyle. Kontrol paneline kaydı ayrı bir görevdir. */
class OpenIncidentsWidget extends Widget
{
    use AuthorizesWidgetByPermission;

    /** Listelenen en çok olay sayısı. */
    private const LIMIT = 5;

    protected static bool $isDiscovered = false;

    protected string $view = 'filament.monitoring.open-incidents';

    protected int|string|array $columnSpan = ['default' => 1, 'md' => 6, 'xl' => 6];

    protected static function requiredPermission(): Permission
    {
        return Permission::IncidentsView;
    }

    /** @return Collection<int, MonitoringIncident> */
    public function incidents(): Collection
    {
        return MonitoringIncident::query()
            ->with(['monitor.installation', 'component'])
            ->where('status', '<>', IncidentStatus::Resolved)
            ->orderBy('started_at')
            ->limit(self::LIMIT)
            ->get();
    }

    public function indexUrl(): string
    {
        return IncidentResource::getUrl('index');
    }
}
