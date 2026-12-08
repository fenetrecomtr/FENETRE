<?php

namespace App\Filament\Widgets\Dashboard;

use App\Auth\Permission;
use App\Contracts\Dashboard\LicenseMetrics;
use App\Filament\Resources\Licensing\Licenses\LicenseResource;
use App\Support\Dashboard\DashboardDomain;
use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\Rows\ExpiringLicenseRow;
use Filament\Support\Icons\Heroicon;

/** Süresi dolmak üzere olan lisanslar (en yakın 30 gün); kalan güne göre 7/14/30 gün rozeti. */
class ExpiringLicenses extends MetricTableWidget
{
    /** Bakılan gün penceresi ve listelenen en çok satır. */
    private const WINDOW_DAYS = 30;

    private const LIMIT = 8;

    protected static ?int $sort = 70;

    protected static function requiredPermission(): Permission
    {
        return Permission::LicensesView;
    }

    protected function refreshDomains(): array
    {
        return [DashboardDomain::Licenses];
    }

    protected function heading(): string
    {
        return __('dashboard_widgets.expiring.heading', ['days' => self::WINDOW_DAYS]);
    }

    protected function icon(): Heroicon
    {
        return Heroicon::OutlinedKey;
    }

    protected function result(): MetricResult
    {
        return app(LicenseMetrics::class)->expiringWithin(self::WINDOW_DAYS, self::LIMIT);
    }

    protected function columns(): array
    {
        return [
            'license' => __('dashboard_widgets.expiring.license'),
            'customer' => __('dashboard_widgets.expiring.customer'),
            'expires' => __('dashboard_widgets.expiring.expires'),
        ];
    }

    /** @param  ExpiringLicenseRow  $row */
    protected function present(object $row): array
    {
        $bucket = collect((array) config('panel.dashboard.expiring_days', [7, 14, 30]))->sort()->first(fn (int $days): bool => $row->daysLeft <= $days) ?? self::WINDOW_DAYS;

        return [
            'cells' => [
                'license' => $row->keyHint,
                'customer' => $row->customerName,
                'expires' => $row->expiresAt->isoFormat('L'),
            ],
            'url' => $this->recordUrl(LicenseResource::class, $row->publicId),
            'badge' => [
                'label' => __('dashboard_widgets.expiring.within', ['days' => $bucket]),
                'color' => $bucket <= 7 ? 'danger' : ($bucket <= 14 ? 'warning' : 'gray'),
            ],
        ];
    }

    protected function emptyHeading(): string
    {
        return __('dashboard_widgets.expiring.empty');
    }

    protected function viewAllUrl(): ?string
    {
        return $this->indexUrl(LicenseResource::class);
    }
}
