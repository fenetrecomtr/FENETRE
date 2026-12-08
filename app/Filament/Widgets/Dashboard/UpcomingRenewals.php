<?php

namespace App\Filament\Widgets\Dashboard;

use App\Auth\Permission;
use App\Contracts\Dashboard\RenewalMetrics;
use App\Filament\Resources\Billing\Subscriptions\SubscriptionResource;
use App\Support\Dashboard\DashboardDomain;
use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\Rows\RenewalRow;
use Filament\Support\Icons\Heroicon;

/** Yaklaşan abonelik yenilemeleri (önümüzdeki 30 gün), tutarıyla. */
class UpcomingRenewals extends MetricTableWidget
{
    private const WINDOW_DAYS = 30;

    private const LIMIT = 8;

    protected static ?int $sort = 60;

    protected static function requiredPermission(): Permission
    {
        return Permission::RenewalsView;
    }

    protected function refreshDomains(): array
    {
        return [DashboardDomain::Renewals, DashboardDomain::Payments];
    }

    protected function heading(): string
    {
        return __('dashboard_widgets.renewals.heading', ['days' => self::WINDOW_DAYS]);
    }

    protected function icon(): Heroicon
    {
        return Heroicon::OutlinedArrowPath;
    }

    protected function result(): MetricResult
    {
        return app(RenewalMetrics::class)->upcoming(self::WINDOW_DAYS, self::LIMIT);
    }

    protected function columns(): array
    {
        return [
            'customer' => __('dashboard_widgets.renewals.customer'),
            'date' => __('dashboard_widgets.renewals.date'),
            'amount' => __('dashboard_widgets.renewals.amount'),
        ];
    }

    /** @param  RenewalRow  $row */
    protected function present(object $row): array
    {
        return [
            'cells' => [
                'customer' => $row->customerName,
                'date' => $row->renewsAt->isoFormat('L'),
                'amount' => $row->amount->format(app()->getLocale()),
            ],
            'url' => $this->recordUrl(SubscriptionResource::class, $row->publicId),
        ];
    }

    protected function emptyHeading(): string
    {
        return __('dashboard_widgets.renewals.empty');
    }

    protected function viewAllUrl(): ?string
    {
        return $this->indexUrl(SubscriptionResource::class);
    }
}
