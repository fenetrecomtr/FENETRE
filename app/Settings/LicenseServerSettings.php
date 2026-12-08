<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Lisans sunucusunun iş kuralı ayarları (panelden değişir). Servisler değerleri `LicenseOptions` sözleşmesi
 * üzerinden okur; kaynağı `SettingsLicenseOptions` sürücüsüdür. Boş (null) alan "sistem varsayılanı" demektir ve
 * `config/licensing.php` değerine düşer. Altyapı/güvenlik değerleri (anahtar dizini, oran sınırları) yapılandırmada kalır.
 */
class LicenseServerSettings extends Settings
{
    /** Lisansta `grace_days` boşken kullanılan ERP tolerans süresi (gün). */
    public ?int $default_grace_days;

    /** Yeni lisansın varsayılan azami alan adı bağı sayısı. */
    public ?int $default_max_activations;

    /** Modül satın alma adresi (yalnız https); boşsa ERP'ye adres döndürülmez. */
    public ?string $purchase_url;

    public ?int $download_link_ttl_minutes;

    public ?int $sharing_alert_threshold;

    public ?bool $auto_suspend_on_sharing;

    public ?int $renewal_courtesy_days;

    public ?int $check_log_retention_days;

    public static function group(): string
    {
        return 'license_server';
    }
}
