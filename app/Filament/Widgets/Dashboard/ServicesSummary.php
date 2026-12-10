<?php

namespace App\Filament\Widgets\Dashboard;

use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Permission;
use App\Contracts\Dashboard\ServiceMetrics;
use App\Filament\Resources\Cms\Services\ServiceResource;
use App\Filament\Widgets\Dashboard\Support\MetricPresenter;
use App\Livewire\Dashboard\Concerns\HasDashboardPlacement;
use App\Livewire\Dashboard\Concerns\RefreshesOnDomainChange;
use App\Support\Dashboard\DashboardDomain;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;

/** Hizmet özeti: toplam hizmet sayfası, en az bir dilde yayımda olanlar ve henüz yayımlanmamış taslaklar. */
class ServicesSummary extends StatsOverviewWidget
{
    use AuthorizesWidgetByPermission;
    use HasDashboardPlacement;
    use RefreshesOnDomainChange;

    protected static ?int $sort = 52;

    protected ?string $pollingInterval = null;

    protected int|array|null $columns = ['default' => 1, 'md' => 3];

    protected static function requiredPermission(): Permission
    {
        return Permission::CmsPagesView;
    }

    protected function refreshDomains(): array
    {
        return [DashboardDomain::Content];
    }

    protected function getStats(): array
    {
        $metrics = app(ServiceMetrics::class);
        $url = ServiceResource::getUrl('index');
        $drafts = $metrics->drafts();

        return [
            MetricPresenter::stat(__('dashboard_widgets.services.total'), $metrics->total(), MetricPresenter::number(...), Heroicon::OutlinedSquares2x2)->url($url),
            MetricPresenter::stat(__('dashboard_widgets.services.published'), $metrics->published(), MetricPresenter::number(...), Heroicon::OutlinedCheckCircle, 'success')->url($url),
            MetricPresenter::stat(__('dashboard_widgets.services.draft'), $drafts, MetricPresenter::number(...), Heroicon::OutlinedPencilSquare, (int) $drafts->value > 0 ? 'warning' : 'gray')->url($url),
        ];
    }
}
