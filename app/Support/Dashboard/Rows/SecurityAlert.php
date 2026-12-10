<?php

namespace App\Support\Dashboard\Rows;

use App\Support\Dashboard\Security\AlertSeverity;
use App\Support\Dashboard\Security\SecurityAlertKey;

/**
 * Hesaplanan güvenlik uyarısı. Metinler dil dosyasında (`dashboard_data.security.checks.<anahtar>`) durur; burada
 * yalnız anahtar, durum anahtarı ve sayısal parametreler taşınır. Kullanıcı e-postası, IP gibi iç bilgi ASLA yoktur:
 * yalnız sayı ve (varsa) ilgili listeye bağlantı.
 */
final readonly class SecurityAlert
{
    /**
     * @param  string  $detail  Durum anahtarı (örn. `expired`); metin `dashboard_data.security.checks.{key}.{detail}`.
     * @param  array<string, scalar>  $params  Metne girecek sayılar/tarihler.
     */
    public function __construct(
        public string $key,
        public string $severity,
        public string $detail,
        public ?string $url = null,
        public array $params = [],
    ) {}

    public function alertKey(): SecurityAlertKey
    {
        return SecurityAlertKey::from($this->key);
    }

    public function severityLevel(): AlertSeverity
    {
        return AlertSeverity::from($this->severity);
    }

    /** Kutucuk başlığı (alanın adı). */
    public function title(): string
    {
        return __("dashboard_data.security.checks.{$this->key}.title");
    }

    /** Uyarının açıklaması. */
    public function message(): string
    {
        $line = "dashboard_data.security.checks.{$this->key}.{$this->detail}";
        $number = $this->params['count'] ?? $this->params['days'] ?? null;

        // Sayıya bağlı iletilerde tekil/çoğul biçim seçilir; sayısız iletiler olduğu gibi çevrilir.
        return $number === null ? __($line, $this->params) : trans_choice($line, (int) $number, $this->params);
    }
}
