<?php

namespace App\Services\Licensing\KeyRotation;

/** Anahtar rotasyonunun zaman kuralları. */
final class KeyRotationPolicy
{
    /**
     * Emekli edilen anahtarın doğrulama güven kümesinde kalmaya devam ettiği süre (gün). Bu sürede, eski
     * anahtarla atılmış imzalar (ör. rotasyondan önce yayımlanmış paketlerin imzası) hâlâ doğrulanır.
     */
    public const DEFAULT_TRANSITION_DAYS = 30;

    public function transitionDays(): int
    {
        return max(1, (int) config('licensing.rotation.transition_days', self::DEFAULT_TRANSITION_DAYS));
    }
}
