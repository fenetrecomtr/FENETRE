<?php

namespace App\Filament\Widgets\Dashboard;

use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Permission;
use App\Contracts\Dashboard\RevenueMetrics;
use App\Filament\Widgets\Dashboard\Concerns\ReadsDashboardFilter;
use App\Filament\Widgets\Dashboard\Support\MetricPresenter;
use App\Livewire\Dashboard\Concerns\HasDashboardPlacement;
use App\Livewire\Dashboard\Concerns\RefreshesOnDomainChange;
use App\Support\Dashboard\DashboardDomain;
use App\Support\Dashboard\MetricResult;
use App\Support\Money;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;

/**
 * Gelir özeti: dönem tahsilatı, aylık yinelenen gelir (MRR) ve yıllık yinelenen gelir (ARR = MRR x 12).
 * Tahsilat (nakit) ile MRR (yinelenen gelir) ayrı kavramlardır ve ayrı kartlarda durur; para birimleri toplanmaz.
 */
class RevenueSummary extends StatsOverviewWidget
{
    use AuthorizesWidgetByPermission;
    use HasDashboardPlacement;
    use ReadsDashboardFilter;
    use RefreshesOnDomainChange;

    /** ARR hesabında MRR'ın çarpanı. */
    private const MONTHS_PER_YEAR = 12;

    protected static ?int $sort = 40;

    protected ?string $pollingInterval = null;

    protected int|array|null $columns = ['default' => 1, 'md' => 3];

    protected static function requiredPermission(): Permission
    {
        return Permission::PaymentsView;
    }

    protected function refreshDomains(): array
    {
        return [DashboardDomain::Payments, DashboardDomain::Licenses];
    }

    protected function getStats(): array
    {
        $metrics = app(RevenueMetrics::class);
        $filter = $this->dashboardFilter();
        $mrr = $metrics->mrr($filter);
        $format = fn (mixed $totals): string => MetricPresenter::money($totals);

        return [
            MetricPresenter::stat(__('dashboard_widgets.revenue.collected'), $metrics->collected($filter), $format, Heroicon::OutlinedBanknotes, 'success'),
            MetricPresenter::stat(__('dashboard_widgets.revenue.mrr'), $mrr, $format, Heroicon::OutlinedArrowPath),
            MetricPresenter::stat(__('dashboard_widgets.revenue.arr'), $this->annualised($mrr), $format, Heroicon::OutlinedCalendarDays),
        ];
    }

    /**
     * MRR sonucundan ARR sonucu türetir; durum ve hesaplanma zamanı korunur (hata/boş/bayat aynen geçer).
     *
     * @param  MetricResult<array<string, Money>>  $mrr
     * @return MetricResult<mixed>
     */
    private function annualised(MetricResult $mrr): MetricResult
    {
        return $mrr->map(fn (array $totals): array => MetricPresenter::scaleMoney($totals, self::MONTHS_PER_YEAR));
    }
}
