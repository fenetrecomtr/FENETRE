<?php

namespace App\Filament\Widgets\Dashboard;

use App\Auth\Permission;
use App\Contracts\Dashboard\LicenseMetrics;
use App\Filament\Resources\Licensing\Licenses\LicenseResource;
use App\Support\Dashboard\DashboardDomain;
use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\Rows\ExpiringLicenseRow;
use Filament\Support\Icons\Heroicon;

/** Süresi dolmak üzere olan lisanslar; pencere ve rozet kovaları `panel.dashboard.expiring_days` listesinden gelir (varsayılan 7/14/30 gün). */
class ExpiringLicenses extends MetricTableWidget
{
    /** Listelenen en çok satır. */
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
        return __('dashboard_widgets.expiring.heading', ['days' => $this->windowDays()]);
    }

    protected function icon(): Heroicon
    {
        return Heroicon::OutlinedKey;
    }

    protected function result(): MetricResult
    {
        return app(LicenseMetrics::class)->expiringWithin($this->windowDays(), self::LIMIT);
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
        $buckets = $this->buckets();
        $index = collect($buckets)->search(fn (int $days): bool => $row->daysLeft <= $days);
        $index = $index === false ? count($buckets) - 1 : $index;
        $bucket = $buckets[$index];

        return [
            'cells' => [
                'license' => $row->keyHint,
                'customer' => $row->customerName,
                'expires' => $row->expiresAt->isoFormat('L'),
            ],
            'url' => $this->recordUrl(LicenseResource::class, $row->publicId),
            'badge' => [
                'label' => __('dashboard_widgets.expiring.within', ['days' => $bucket]),
                // Renk kovanın sıralamasından gelir: en yakın kova tehlike, ikincisi uyarı, kalanlar nötr.
                'color' => match ($index) {
                    0 => 'danger',
                    1 => 'warning',
                    default => 'gray',
                },
            ],
        ];
    }

    /**
     * Rozet kovaları: yapılandırmadaki gün sayıları, küçükten büyüğe.
     *
     * @return non-empty-list<int>
     */
    private function buckets(): array
    {
        $days = array_values(collect((array) config('panel.dashboard.expiring_days', [7, 14, 30]))
            ->map(fn (mixed $day): int => (int) $day)
            ->filter(fn (int $day): bool => $day > 0)
            ->unique()
            ->sort()
            ->all());

        return $days === [] ? [30] : $days;
    }

    /** Bakılan gün penceresi: kova listesinin en büyük değeri. */
    private function windowDays(): int
    {
        return max($this->buckets());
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
