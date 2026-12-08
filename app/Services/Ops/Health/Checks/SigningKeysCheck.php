<?php

namespace App\Services\Ops\Health\Checks;

use App\Services\Licensing\SigningKeyManager;
use App\Services\Ops\Health\HealthCheck;
use App\Services\Ops\Health\HealthCheckKey;
use App\Services\Ops\Health\HealthResult;

/**
 * Lisans imza anahtarının varlığı ve yaşı: etkin anahtar yoksa lisans cevapları imzalanamaz (kritik);
 * bir yıldan eski anahtar için rotasyon hatırlatılır (uyarı). Anahtar içeriği ve yolu asla gösterilmez.
 */
final class SigningKeysCheck implements HealthCheck
{
    /** Etkin anahtar bu yaştan (gün) eskiyse rotasyon uyarısı verilir. */
    private const ROTATION_REMINDER_DAYS = 365;

    public function __construct(private readonly SigningKeyManager $keys) {}

    public function key(): HealthCheckKey
    {
        return HealthCheckKey::SigningKeys;
    }

    public function run(): HealthResult
    {
        $active = $this->keys->activeKey();

        if ($active === null) {
            return HealthResult::critical('no_active_key');
        }

        $ageDays = (int) ($active->activated_at ?? $active->created_at)->diffInDays(now(), true);

        return $ageDays >= self::ROTATION_REMINDER_DAYS
            ? HealthResult::warning('rotation_due', ['key_age_days' => $ageDays])
            : HealthResult::ok('ok', ['key_age_days' => $ageDays]);
    }
}
