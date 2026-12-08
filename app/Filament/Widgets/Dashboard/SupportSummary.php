<?php

namespace App\Filament\Widgets\Dashboard;

use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Permission;
use App\Contracts\Dashboard\SupportMetrics;
use App\Filament\Widgets\Dashboard\Support\MetricPresenter;
use App\Livewire\Dashboard\Concerns\HasDashboardPlacement;
use App\Livewire\Dashboard\Concerns\RefreshesOnDomainChange;
use App\Support\Dashboard\DashboardDomain;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;

/** Destek özeti: açık, acil, SLA süresi aşılan (risk) ve atanmamış talepler. Dönem süzgecinden bağımsız, anlık sayılardır. */
class SupportSummary extends StatsOverviewWidget
{
    use AuthorizesWidgetByPermission;
    use HasDashboardPlacement;
    use RefreshesOnDomainChange;

    protected static ?int $sort = 50;

    protected ?string $pollingInterval = null;

    protected int|array|null $columns = ['default' => 1, 'md' => 2];

    protected int|string|array $columnSpan = ['default' => 1, 'md' => 6, 'xl' => 4];

    protected static function requiredPermission(): Permission
    {
        return Permission::TicketsView;
    }

    protected function refreshDomains(): array
    {
        return [DashboardDomain::Support];
    }

    protected function getStats(): array
    {
        $metrics = app(SupportMetrics::class);
        $number = MetricPresenter::number(...);

        return [
            MetricPresenter::stat(__('dashboard_widgets.support.open'), $metrics->openCount(), $number, Heroicon::OutlinedLifebuoy, 'warning'),
            MetricPresenter::stat(__('dashboard_widgets.support.urgent'), $metrics->urgentCount(), $number, Heroicon::OutlinedExclamationTriangle, 'danger'),
            MetricPresenter::stat(__('dashboard_widgets.support.sla_risk'), $metrics->overdueCount(), $number, Heroicon::OutlinedClock, 'danger'),
            MetricPresenter::stat(__('dashboard_widgets.support.unassigned'), $metrics->unassignedCount(), $number, Heroicon::OutlinedUserMinus),
        ];
    }
}
