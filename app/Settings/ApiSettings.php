<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Genel API'nin panelden yönetilen işletme ayarları. Her alan bir GEÇERSİZ KILMA'dır: null = `config/api.php` (ortam)
 * değeri geçerli, dolu = panel değeri öncelikli. Okuma `ApiOptions` üzerinden yapılır (başka yerde sayı tekrarlanmaz).
 * Altyapı/güvenlik değerleri (SSRF gevşetme, Turnstile anahtarları) bilerek burada DEĞİL, yalnız ortamdadır.
 */
class ApiSettings extends Settings
{
    /** API kapalıysa kimlikli uçlar 503 döner. */
    public ?bool $enabled;

    public ?int $token_default_days;

    public ?int $token_max_days;

    /** Açıksa her jeton için IP/CIDR izin listesi zorunludur. */
    public ?bool $require_ip_allowlist;

    /** Jeton başına dakikalık istek sınırı. */
    public ?int $rate_limit_per_minute;

    public ?bool $webhooks_enabled;

    public ?int $webhooks_max_endpoints;

    public static function group(): string
    {
        return 'api';
    }
}
