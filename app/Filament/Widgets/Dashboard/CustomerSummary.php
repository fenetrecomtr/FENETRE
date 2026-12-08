<?php

namespace App\Filament\Widgets\Dashboard;

use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Permission;
use App\Contracts\Dashboard\CustomerMetrics;
use App\Filament\Widgets\Dashboard\Concerns\ReadsDashboardFilter;
use App\Filament\Widgets\Dashboard\Support\MetricPresenter;
use App\Livewire\Dashboard\Concerns\HasDashboardPlacement;
use App\Livewire\Dashboard\Concerns\RefreshesOnDomainChange;
use App\Support\Dashboard\DashboardDomain;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;

/** Müşteri özeti: toplam müşteri sayısı ve seçili dönemde eklenenler (önceki dönemle karşılaştırmalı). */
class CustomerSummary extends StatsOverviewWidget
{
    use AuthorizesWidgetByPermission;
    use HasDashboardPlacement;
    use ReadsDashboardFilter;
    use RefreshesOnDomainChange;

    protected static ?int $sort = 30;

    protected ?string $pollingInterval = null;

    protected int|array|null $columns = ['default' => 1, 'md' => 2];

    protected static function requiredPermission(): Permission
    {
        return Permission::CustomersView;
    }

    protected function refreshDomains(): array
    {
        return [DashboardDomain::Customers];
    }

    protected function getStats(): array
    {
        $metrics = app(CustomerMetrics::class);

        return [
            MetricPresenter::stat(__('dashboard_widgets.customers.total'), $metrics->total(), MetricPresenter::number(...), Heroicon::OutlinedUsers),
            MetricPresenter::stat(__('dashboard_widgets.customers.new'), $metrics->newInRange($this->dashboardFilter()), MetricPresenter::number(...), Heroicon::OutlinedUserPlus, 'success'),
        ];
    }
}
