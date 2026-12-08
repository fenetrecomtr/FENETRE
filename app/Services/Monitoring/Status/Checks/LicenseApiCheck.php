<?php

namespace App\Services\Monitoring\Status\Checks;

use App\Enums\Licensing\SigningKeyStatus;
use App\Enums\Monitoring\HealthState;
use App\Models\License;
use App\Models\LicenseSigningKey;
use Throwable;

/** Lisans API'si: etkin imza anahtarı okunabilir ve lisans tablosu yanıt veriyor mu? */
final class LicenseApiCheck implements ComponentCheck
{
    /** Veritabanı sorgusunun "yavaş" sayılacağı süre (milisaniye). */
    private const SLOW_QUERY_MS = 1500;

    public function evaluate(): HealthState
    {
        try {
            $startedAt = hrtime(true);

            $hasActiveKey = LicenseSigningKey::query()->where('status', SigningKeyStatus::Active)->exists();
            License::query()->limit(1)->exists();

            $elapsedMs = (hrtime(true) - $startedAt) / 1_000_000;
        } catch (Throwable) {
            return HealthState::Down;
        }

        if (! $hasActiveKey) {
            return HealthState::Down;
        }

        return $elapsedMs > self::SLOW_QUERY_MS ? HealthState::Degraded : HealthState::Up;
    }
}
