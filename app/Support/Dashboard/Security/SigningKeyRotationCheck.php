<?php

namespace App\Support\Dashboard\Security;

use App\Enums\Licensing\LicenseStatus;
use App\Enums\Licensing\SigningKeyStatus;
use App\Models\License;
use App\Models\LicenseSigningKey;
use App\Support\Dashboard\Rows\SecurityAlert;

/**
 * Lisans imzalama anahtarı: etkin lisans varken etkin anahtar yoksa kritik; etkin anahtar bir yıldan eskiyse ve devreye
 * hazır "sonraki" anahtar yoksa uyarı (dönüşüm planlanmalı).
 */
final class SigningKeyRotationCheck implements SecurityCheck
{
    /** Etkin anahtarın dönüşüm uyarısı verilmeden önceki en çok yaşı (gün). */
    public const MAX_AGE_DAYS = 365;

    public function evaluate(): ?SecurityAlert
    {
        $key = SecurityAlertKey::SigningKey->value;
        $active = LicenseSigningKey::query()->where('status', SigningKeyStatus::Active->value)->first(['id', 'activated_at']);

        if ($active === null) {
            return License::query()->where('status', LicenseStatus::Active->value)->exists()
                ? new SecurityAlert($key, AlertSeverity::Critical->value, 'no_active_key')
                : null;
        }

        $age = (int) ($active->activated_at?->diffInDays(now()) ?? 0);

        if ($age <= self::MAX_AGE_DAYS || LicenseSigningKey::query()->where('status', SigningKeyStatus::Next->value)->exists()) {
            return null;
        }

        return new SecurityAlert($key, AlertSeverity::Warning->value, 'rotation_due', params: ['days' => $age]);
    }
}
