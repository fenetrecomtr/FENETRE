<?php

namespace App\Services\Licensing;

use App\Enums\Licensing\CheckOutcome;
use App\Enums\Licensing\LicenseEndpoint;
use App\Enums\Licensing\LicenseStatus;
use App\Models\License;
use App\Models\LicenseCheckLog;
use App\Services\Licensing\Events\LicenseSharingSuspected;
use Illuminate\Support\Facades\Cache;

/**
 * Lisans paylaşımı tespiti: 24 saat içinde aynı lisans için eşiğin üzerinde FARKLI alan adı reddedilirse
 * `LicenseSharingSuspected` olayı yayınlanır (günde en çok bir kez). Ayar açıksa lisans otomatik askıya alınır.
 */
final class SharingMonitor
{
    private const WINDOW_HOURS = 24;

    public function __construct(private readonly LicenseOptions $options) {}

    /** Reddedilen bir `activate` çağrısını değerlendirir. İstek günlüğü sonradan yazıldığından geçerli alan adı ayrıca eklenir. */
    public function recordRejection(License $license, string $domain): void
    {
        $domains = LicenseCheckLog::query()
            ->where('license_id', $license->getKey())
            ->where('endpoint', LicenseEndpoint::Activate)
            ->where('outcome', CheckOutcome::DomainMismatch)
            ->where('created_at', '>=', now()->subHours(self::WINDOW_HOURS))
            ->whereNotNull('domain')
            ->distinct()
            ->pluck('domain')
            ->push($domain)
            ->map(fn (string $value): string => DomainName::normalize($value))
            ->unique()
            ->values();

        if ($domains->count() < $this->options->sharingAlertThreshold()) {
            return;
        }

        if (! Cache::add('license:sharing-alert:'.$license->getKey(), true, now()->addHours(self::WINDOW_HOURS))) {
            return;
        }

        $suspended = $this->options->autoSuspendOnSharing() && $this->suspend($license);

        event(new LicenseSharingSuspected($license, array_values($domains->all()), $suspended));
    }

    private function suspend(License $license): bool
    {
        if ($license->status !== LicenseStatus::Active) {
            return false;
        }

        $license->forceFill([
            'status' => LicenseStatus::Suspended,
            'status_reason' => License::SYSTEM_REASON_PREFIX.'sharing_detected',
            'status_changed_at' => now(),
        ])->save();

        return true;
    }
}
