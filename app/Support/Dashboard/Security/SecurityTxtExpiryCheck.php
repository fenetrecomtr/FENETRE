<?php

namespace App\Support\Dashboard\Security;

use App\Models\SeoTextFile;
use App\Support\Dashboard\Rows\SecurityAlert;
use App\Support\Seo\Enums\TextFileKey;
use App\Support\Seo\Geo\SecurityTxtExpiry;

/**
 * security.txt `Expires` süresi (RFC 9116): süresi geçmiş kritik, 30 gün içinde dolacak ya da `Expires` hiç yoksa uyarı.
 * Dosya yayında değilse yalnız bilgi verilir. Süre kuralı günlük denetim komutuyla aynı sınıftan (`SecurityTxtExpiry`) gelir.
 */
final class SecurityTxtExpiryCheck implements SecurityCheck
{
    public function __construct(private readonly SecurityTxtExpiry $expiry) {}

    public function evaluate(): ?SecurityAlert
    {
        $key = SecurityAlertKey::SecurityTxt->value;

        $published = SeoTextFile::query()->where('key', TextFileKey::Security->value)->where('is_enabled', true)->exists();

        if (! $published) {
            return new SecurityAlert($key, AlertSeverity::Info->value, 'disabled');
        }

        $expiresAt = $this->expiry->expiresAt();

        if ($expiresAt === null) {
            return new SecurityAlert($key, AlertSeverity::Warning->value, 'missing_expires');
        }

        if ($this->expiry->isExpired()) {
            return new SecurityAlert($key, AlertSeverity::Critical->value, 'expired', params: ['date' => $expiresAt->toDateString()]);
        }

        return $this->expiry->isDueSoon()
            ? new SecurityAlert($key, AlertSeverity::Warning->value, 'expiring', params: ['date' => $expiresAt->toDateString(), 'days' => (int) now()->startOfDay()->diffInDays($expiresAt->startOfDay())])
            : null;
    }
}
