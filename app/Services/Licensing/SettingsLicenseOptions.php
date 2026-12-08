<?php

namespace App\Services\Licensing;

use App\Settings\LicenseServerSettings;

/**
 * Panel ayarlarından (`LicenseServerSettings`) okuyan `LicenseOptions` sürücüsü. Ayarda değer yoksa
 * (ya da ayar deposu henüz hazır değilse) `ConfigLicenseOptions` yapılandırma varsayılanına düşer; her değer
 * aynı sınırlara kırpılır, böylece panelden girilen uç değer ERP sözleşmesini bozamaz.
 */
final class SettingsLicenseOptions extends ConfigLicenseOptions
{
    public function __construct(private readonly LicenseServerSettings $settings) {}

    public function defaultGraceDays(): int
    {
        return $this->settings->default_grace_days === null ? parent::defaultGraceDays() : max(0, min(60, $this->settings->default_grace_days));
    }

    public function defaultMaxActivations(): int
    {
        return $this->settings->default_max_activations === null ? parent::defaultMaxActivations() : max(1, min(20, $this->settings->default_max_activations));
    }

    public function purchaseUrl(): ?string
    {
        $url = $this->settings->purchase_url;

        return $url === null || $url === '' ? parent::purchaseUrl() : self::safeHttpsUrl($url);
    }

    public function downloadLinkTtlMinutes(): int
    {
        return $this->settings->download_link_ttl_minutes === null ? parent::downloadLinkTtlMinutes() : max(5, min(60, $this->settings->download_link_ttl_minutes));
    }

    public function sharingAlertThreshold(): int
    {
        return $this->settings->sharing_alert_threshold === null ? parent::sharingAlertThreshold() : max(2, $this->settings->sharing_alert_threshold);
    }

    public function autoSuspendOnSharing(): bool
    {
        return $this->settings->auto_suspend_on_sharing ?? parent::autoSuspendOnSharing();
    }

    public function renewalCourtesyDays(): int
    {
        return $this->settings->renewal_courtesy_days === null ? parent::renewalCourtesyDays() : max(0, min(30, $this->settings->renewal_courtesy_days));
    }

    public function checkLogRetentionDays(): int
    {
        return $this->settings->check_log_retention_days === null ? parent::checkLogRetentionDays() : max(30, min(730, $this->settings->check_log_retention_days));
    }
}
