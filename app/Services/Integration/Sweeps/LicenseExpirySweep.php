<?php

namespace App\Services\Integration\Sweeps;

use App\Enums\Licensing\LicenseStatus;
use App\Models\License;
use App\Services\Integration\Signals\LicenseSignals;
use Carbon\CarbonImmutable;

/**
 * Etkin lisansların bitiş tarihini izler: 30/14/7/1 gün kala "yaklaşıyor", bitiş tarihi geçince "doldu" bildirimi.
 * Aynı eşik / aynı bitiş tarihi için ikinci bildirim tekilleştirme anahtarıyla bastırılır; eski (30 günden önce
 * dolmuş) lisanslar için geriye dönük bildirim yapılmaz.
 */
final class LicenseExpirySweep implements Sweep
{
    /** Hatırlatma eşikleri (gün); en küçük uygun eşik seçilir. */
    public const THRESHOLDS = [1, 7, 14, 30];

    /** Dolalı bu kadar gün geçmiş lisanslar için "doldu" bildirimi artık gönderilmez. */
    private const EXPIRED_LOOKBACK_DAYS = 30;

    public function __construct(private readonly LicenseSignals $signals) {}

    public function group(): SweepGroup
    {
        return SweepGroup::Daily;
    }

    public function name(): string
    {
        return 'license-expiry';
    }

    public function run(CarbonImmutable $now): int
    {
        $sent = 0;

        License::query()
            ->with(['customer', 'plan'])
            ->where('status', LicenseStatus::Active)
            ->whereNotNull('expires_at')
            ->whereBetween('expires_at', [$now->subDays(self::EXPIRED_LOOKBACK_DAYS), $now->addDays(max(self::THRESHOLDS))])
            ->each(function (License $license) use ($now, &$sent): void {
                if ($license->expires_at->lte($now)) {
                    $this->signals->expired($license);
                } else {
                    $daysLeft = (int) ceil($now->diffInHours($license->expires_at, true) / 24);
                    $this->signals->expiring($license, $daysLeft, $this->bucket($daysLeft));
                }

                $sent++;
            });

        return $sent;
    }

    /** Kalan güne karşılık gelen en küçük eşik. */
    private function bucket(int $daysLeft): int
    {
        foreach (self::THRESHOLDS as $threshold) {
            if ($daysLeft <= $threshold) {
                return $threshold;
            }
        }

        return max(self::THRESHOLDS);
    }
}
