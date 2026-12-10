<?php

namespace App\Services\Monitoring\Probe;

use App\Enums\Monitoring\ProbeFailure;
use App\Models\Monitoring\InstallationMonitor;
use App\Services\Licensing\DomainName;
use App\Settings\MonitoringSettings;
use App\Support\Monitoring\Thresholds;

/**
 * İzleyiciden denetim hedefini türetir ve doğrular: `probe_url` varsa o, yoksa kurulumun alan adı + varsayılan yol.
 *
 * Geçerli hedef: yalnız `https` (ayar açıksa `http` de), kullanıcı bilgisi ve özel port yok, alan adı geçerli
 * biçimde ya da IP. Geçersizse `blocked_target` ile reddedilir; ağ erişimi ayrıca `SsrfGuard`'da denetlenir.
 */
class ProbeTargetResolver
{
    /** Türetilen hedeflerin şeması. */
    private const DEFAULT_SCHEME = 'https';

    public function __construct(private readonly MonitoringSettings $settings) {}

    /** @throws ProbeException */
    public function for(InstallationMonitor $monitor, Thresholds $thresholds): ProbeTarget
    {
        $url = $monitor->probe_url ?: $this->derivedUrl($monitor);
        $parts = parse_url($url);

        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            throw new ProbeException(ProbeFailure::BlockedTarget, 'Probe URL is not valid.');
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower(trim($parts['host'], '[]'));

        if (! $this->schemeAllowed($scheme)) {
            throw new ProbeException(ProbeFailure::BlockedTarget, 'Probe URL scheme is not allowed.');
        }

        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            throw new ProbeException(ProbeFailure::BlockedTarget, 'Probe URL must not carry credentials or a custom port.');
        }

        if (! DomainName::isValid($host) && filter_var($host, FILTER_VALIDATE_IP) === false) {
            throw new ProbeException(ProbeFailure::BlockedTarget, 'Probe host is not valid.');
        }

        return new ProbeTarget(
            url: $scheme.'://'.self::authority($host).($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : ''),
            scheme: $scheme,
            host: $host,
            expectedStatus: ExpectedStatus::parse($monitor->expected_status),
            keyword: filled($monitor->expected_keyword) ? $monitor->expected_keyword : null,
            method: strtoupper((string) $monitor->probe_method) === 'HEAD' ? 'HEAD' : 'GET',
            timeoutSeconds: $thresholds->probeTimeoutSeconds,
        );
    }

    /** Varsayılan hedef: güvenli şema + kurulumun alan adı + varsayılan yol; alan adı yoksa denetlenecek bir şey yoktur. */
    private function derivedUrl(InstallationMonitor $monitor): string
    {
        $domain = $monitor->installation?->domain;

        if (blank($domain)) {
            throw new ProbeException(ProbeFailure::BlockedTarget, 'Installation has no domain to probe.');
        }

        return self::DEFAULT_SCHEME.'://'.$domain.'/'.ltrim($this->settings->default_probe_path, '/');
    }

    private function schemeAllowed(string $scheme): bool
    {
        return $scheme === 'https' || ($scheme === 'http' && $this->settings->allow_http_probes);
    }

    /** IPv6 değişmez adresleri köşeli parantezle yazılır. */
    public static function authority(string $host): string
    {
        return str_contains($host, ':') ? '['.$host.']' : $host;
    }
}
