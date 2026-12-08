<?php

namespace App\Support\Seo\Geo;

use App\Settings\SeoSettings;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * security.txt `Expires` durumu (RFC 9116: süresi dolmuş dosya geçersizdir ve yayımlanmamalıdır).
 * Hem yayın denetleyicisi hem de günlük denetim komutu aynı kuralı kullanır.
 */
final class SecurityTxtExpiry
{
    /** Bu kadar günden yakın bitiş "yakında" sayılır ve yöneticiye bildirilir. */
    public const WARNING_DAYS = 30;

    public function __construct(private readonly SeoSettings $seo) {}

    public function expiresAt(): ?CarbonImmutable
    {
        if (blank($this->seo->security_expires)) {
            return null;
        }

        try {
            return CarbonImmutable::parse($this->seo->security_expires)->endOfDay();
        } catch (Throwable) {
            return null;
        }
    }

    /** Tarih yoksa veya geçmişse dosya yayımlanmaz. */
    public function isExpired(): bool
    {
        $expiresAt = $this->expiresAt();

        return $expiresAt === null || $expiresAt->isPast();
    }

    /** Süre dolmasına yaklaşıldı mı (dolmuşsa da true). */
    public function isDueSoon(): bool
    {
        $expiresAt = $this->expiresAt();

        return $expiresAt === null || $expiresAt->lessThan(now()->addDays(self::WARNING_DAYS));
    }
}
