<?php

namespace App\Filament\Resources\Monitoring\Support;

use App\Services\Licensing\DomainName;
use App\Settings\MonitoringSettings;
use Closure;

/**
 * İzleyici yapılandırma alanlarının paylaşılan doğrulama kuralları (form ve testler aynı sınıfı kullanır).
 * Sınırlar `Thresholds` sınıfındaki sınırlarla aynıdır (denetim aralığı alt sınırı hariç); sınır dışı değer motorda istisna olurdu,
 * burada form hatasına çevrilir.
 */
final class MonitorConfigurationRules
{
    /** Denetim aralığı (saniye): zamanlayıcı dakikada bir çalıştığından alt sınır 60'tır (motor 30'u da kabul eder). */
    public const INTERVAL = [60, 3600];

    /** Zaman aşımı (saniye). */
    public const TIMEOUT = [1, 60];

    /** Yavaşlayan eşiği (milisaniye). */
    public const DEGRADED_LATENCY = [100, 60000];

    /** Bayat eşiği (dakika). */
    public const STALE_MINUTES = [5, 100000];

    /** Beklenen durum kodu: tek kod, aralık veya virgüllü liste (örn. `200-299`, `200,204,301-302`). */
    public const EXPECTED_STATUS_PATTERN = '/^\d{3}(-\d{3})?(,\d{3}(-\d{3})?)*$/';

    /**
     * Denetim adresi kuralı: izinli şema ve kurulumun alan adıyla aynı host. Alan adı henüz bilinmiyorsa
     * (yeni kurulum yazılırken boş) host karşılaştırması atlanır.
     *
     * @param  Closure(): ?string  $domain  Kurulumun alan adını döndürür
     */
    public static function probeUrl(Closure $domain): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($domain): void {
            if (blank($value)) {
                return;
            }

            $parts = parse_url((string) $value);
            $scheme = strtolower((string) ($parts['scheme'] ?? ''));
            $allowed = app(MonitoringSettings::class)->allow_http_probes ? ['https', 'http'] : ['https'];

            if (! in_array($scheme, $allowed, true) || ! isset($parts['host'])) {
                $fail(__('monitoring_panel.validation.probe_url_scheme'));

                return;
            }

            if (isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
                $fail(__('monitoring_panel.validation.probe_url_authority'));

                return;
            }

            $installationDomain = $domain();

            if (filled($installationDomain) && DomainName::normalize($parts['host']) !== DomainName::normalize($installationDomain)) {
                $fail(__('monitoring_panel.validation.probe_url_host'));
            }
        };
    }
}
