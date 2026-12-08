<?php

namespace App\Filament\Widgets\Dashboard;

use App\Auth\Permission;
use App\Contracts\Dashboard\RevenueMetrics;
use App\Filament\Resources\Billing\Payments\PaymentResource;
use App\Support\Dashboard\DashboardDomain;
use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\Rows\PaymentFailureRow;
use Filament\Support\Icons\Heroicon;

/** Seçili dönemde başarısız olan ödemeler; sayaç rozeti toplam başarısız sayısını gösterir. */
class PaymentFailures extends MetricTableWidget
{
    private const LIMIT = 8;

    protected static ?int $sort = 80;

    protected static function requiredPermission(): Permission
    {
        return Permission::PaymentsView;
    }

    protected function refreshDomains(): array
    {
        return [DashboardDomain::Payments];
    }

    protected function heading(): string
    {
        $count = app(RevenueMetrics::class)->failureCount($this->dashboardFilter())->valueOr(null);

        return $count === null || $count === 0
            ? __('dashboard_widgets.failures.heading')
            : __('dashboard_widgets.failures.heading_with_count', ['count' => $count]);
    }

    protected function icon(): Heroicon
    {
        return Heroicon::OutlinedCreditCard;
    }

    protected function result(): MetricResult
    {
        return app(RevenueMetrics::class)->failures($this->dashboardFilter(), self::LIMIT);
    }

    protected function columns(): array
    {
        return [
            'customer' => __('dashboard_widgets.failures.customer'),
            'amount' => __('dashboard_widgets.failures.amount'),
            'reason' => __('dashboard_widgets.failures.reason'),
            'date' => __('dashboard_widgets.failures.date'),
        ];
    }

    /** @param  PaymentFailureRow  $row */
    protected function present(object $row): array
    {
        return [
            'cells' => [
                'customer' => $row->customerName,
                'amount' => $row->amount->format(app()->getLocale()),
                'reason' => $row->reason !== '' ? $row->reason : '—',
                'date' => $row->failedAt->isoFormat('L LT'),
            ],
            'url' => $this->recordUrl(PaymentResource::class, $row->publicId),
        ];
    }

    protected function emptyHeading(): string
    {
        return __('dashboard_widgets.failures.empty');
    }

    protected function viewAllUrl(): ?string
    {
        return $this->indexUrl(PaymentResource::class);
    }
}
