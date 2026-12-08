<?php

namespace App\Services\Licensing\Release;

use App\Models\License;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Paket ucunun sayaçları: lisans başına saatlik indirme sınırı ve bağlantı başına kullanım sınırı.
 * Sayaçlar önbellekte (`RateLimiter`) tutulur; ham anahtar ya da bağlantı içeriği saklanmaz.
 */
final class DownloadGuard
{
    private const HOUR_SECONDS = 3600;

    /** Lisansın saatlik indirme sınırı aşıldı mı? */
    public function licenseLimited(License $license): bool
    {
        return RateLimiter::tooManyAttempts($this->licenseKey($license), $this->hourlyLimit());
    }

    /** Sınır aşıldıysa yeniden denemeye kalan saniye. */
    public function retryAfter(License $license): int
    {
        return RateLimiter::availableIn($this->licenseKey($license));
    }

    /** Bağlantının kullanım hakkını tüketir; hak kalmadıysa false döner (atomik sayaç). */
    public function consumeGrant(string $grant): bool
    {
        $used = RateLimiter::increment('license-grant:'.hash('sha256', $grant), self::HOUR_SECONDS);

        return $used <= DownloadLinkIssuer::MAX_USES;
    }

    /** Başarıyla başlatılan indirmeyi lisansın saatlik sayacına yazar. */
    public function recordDownload(License $license): void
    {
        RateLimiter::hit($this->licenseKey($license), self::HOUR_SECONDS);
    }

    private function licenseKey(License $license): string
    {
        return 'license-package:'.$license->public_id;
    }

    private function hourlyLimit(): int
    {
        return max(1, (int) config('licensing.limits.package_per_hour'));
    }
}
