<?php

namespace App\Services\Licensing;

/** `config/licensing.php` içindeki varsayılanlardan okuyan `LicenseOptions` sürücüsü. */
class ConfigLicenseOptions implements LicenseOptions
{
    public function defaultGraceDays(): int
    {
        return max(0, min(60, (int) config('licensing.defaults.grace_days')));
    }

    public function defaultMaxActivations(): int
    {
        return max(1, min(20, (int) config('licensing.defaults.max_activations')));
    }

    public function purchaseUrl(): ?string
    {
        $url = config('licensing.defaults.purchase_url');

        return is_string($url) ? self::safeHttpsUrl($url) : null;
    }

    /**
     * Yalnız https, kullanıcı bilgisi (`kullanıcı:parola@`) ve parça (`#...`) içermeyen geçerli adres döner;
     * aksi halde null. Adrese sonradan sorgu eklendiği için parça/kimlik bilgisi taşıyan adres reddedilir.
     */
    protected static function safeHttpsUrl(string $url): ?string
    {
        if (! str_starts_with(strtolower($url), 'https://') || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($url);

        if ($parts === false || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment']) || str_contains($url, '#')) {
            return null;
        }

        return $url;
    }

    public function downloadLinkTtlMinutes(): int
    {
        return max(5, min(60, (int) config('licensing.defaults.download_link_ttl_minutes')));
    }

    public function sharingAlertThreshold(): int
    {
        return max(2, (int) config('licensing.defaults.sharing_alert_threshold'));
    }

    public function autoSuspendOnSharing(): bool
    {
        return (bool) config('licensing.defaults.auto_suspend_on_sharing');
    }

    public function renewalCourtesyDays(): int
    {
        return max(0, min(30, (int) config('licensing.defaults.renewal_courtesy_days')));
    }

    public function checkLogRetentionDays(): int
    {
        return max(30, min(730, (int) config('licensing.check_log_retention_days')));
    }
}
