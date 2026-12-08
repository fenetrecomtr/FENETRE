<?php

namespace App\Support\Dashboard\Sources;

use App\Contracts\Dashboard\LicenseMetrics;
use App\Enums\Licensing\ActivationStatus;
use App\Enums\Licensing\LicenseStatus;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Support\Dashboard\Cache\RemembersMetric;
use App\Support\Dashboard\DashboardDomain;
use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\Rows\ActivationSummary;
use App\Support\Dashboard\Rows\ExpiringLicenseRow;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Lisans ölçümleri. Ham lisans anahtarı HİÇBİR sorguda okunmaz (sütun listeleri açıktır); yalnız `key_hint` taşınır.
 * "Etkin" = durumu `active` ve süresi dolmamış; süresi dolmuş etkin lisanslar ayrı `expired` sayacında görünür.
 */
final class EloquentLicenseMetrics implements LicenseMetrics
{
    use RemembersMetric;

    /** Durum dağılımına eklenen, veritabanında durum olmayan ek anahtar (etkin ama süresi dolmuş). */
    public const EXPIRED_KEY = 'expired';

    public function activeCount(): MetricResult
    {
        return $this->remember(DashboardDomain::Licenses, 'active', null, $this->ttl('counts'), fn (): MetricResult => MetricResult::value($this->live()->count()));
    }

    public function byStatus(): MetricResult
    {
        return $this->remember(DashboardDomain::Licenses, 'by_status', null, $this->ttl('counts'), function (): MetricResult {
            $counts = array_fill_keys(array_map(fn (LicenseStatus $status): string => $status->value, LicenseStatus::cases()), 0);
            $counts[self::EXPIRED_KEY] = 0;

            foreach (License::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status') as $status => $total) {
                $counts[(string) $status] = (int) $total;
            }

            $expired = License::query()->where('status', LicenseStatus::Active->value)->whereNotNull('expires_at')->where('expires_at', '<=', now())->count();
            $counts[LicenseStatus::Active->value] -= $expired;
            $counts[self::EXPIRED_KEY] = $expired;

            return MetricResult::value($counts);
        });
    }

    public function activations(): MetricResult
    {
        return $this->remember(DashboardDomain::Licenses, 'activations', null, $this->ttl('counts'), function (): MetricResult {
            $counts = LicenseActivation::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
            $active = (int) ($counts[ActivationStatus::Active->value] ?? 0);
            $released = (int) ($counts[ActivationStatus::Released->value] ?? 0);

            return MetricResult::value(new ActivationSummary($active, $released, $active + $released));
        });
    }

    public function expiringWithin(int $days, int $limit): MetricResult
    {
        return $this->remember(DashboardDomain::Licenses, "expiring:{$days}:{$limit}", null, $this->ttl('lists'), function () use ($days, $limit): MetricResult {
            $now = CarbonImmutable::now();

            $rows = $this->live()
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', $now->addDays($days))
                ->select(['id', 'public_id', 'customer_id', 'key_hint', 'expires_at'])
                ->with(['customer' => fn ($query) => $query->withTrashed()->select(['id', 'name'])])
                ->orderBy('expires_at')
                ->limit($limit)
                ->get()
                ->map(fn (License $license): ExpiringLicenseRow => new ExpiringLicenseRow(
                    $license->public_id,
                    (string) $license->key_hint,
                    $license->customer->name,
                    CarbonImmutable::instance($license->expires_at),
                    max(0, (int) ceil($now->diffInDays($license->expires_at, false))),
                ))
                ->all();

            return $rows === [] ? MetricResult::empty() : MetricResult::value($rows);
        });
    }

    /**
     * Etkin ve süresi dolmamış lisanslar.
     *
     * @return Builder<License>
     */
    private function live(): Builder
    {
        return License::query()
            ->where('status', LicenseStatus::Active->value)
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    private function ttl(string $kind): int
    {
        return (int) config("panel.dashboard.cache_ttl.{$kind}", 60);
    }
}
