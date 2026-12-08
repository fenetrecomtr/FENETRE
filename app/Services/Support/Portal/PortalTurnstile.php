<?php

namespace App\Services\Support\Portal;

use App\Services\Api\Turnstile\TurnstileVerifier;

/**
 * Genel destek formlarının (talep formu, "Taleplerimi bul") bot doğrulaması. Anahtarlar tek kaynaktan, `config('api.turnstile')`
 * altından okunur (`TurnstileVerifier`); bu sınıf yalnız destek formuna özgü "kapalıysa ne olur" kararını verir:
 *
 * - Turnstile açıksa her gönderim Cloudflare ile doğrulanır; ulaşılamazsa `fail_mode` (varsayılan `closed`) uygulanır.
 * - Turnstile kapalıyken gönderim yalnız yerel/test ortamında serbesttir; üretimde (`support.portal.require_turnstile`)
 *   anahtarsız form kapalıdır (fail-closed). Böylece eksik yapılandırma sessizce korumasız bir form bırakmaz.
 */
class PortalTurnstile
{
    /** Turnstile bileşen betiğinin varsayılan adresi; `config('site.forms.turnstile_script_url')` ile değiştirilebilir. */
    private const DEFAULT_SCRIPT_URL = 'https://challenges.cloudflare.com/turnstile/v0/api.js';

    public function __construct(private readonly TurnstileVerifier $verifier) {}

    /** Widget'ın çizileceği site anahtarı; doğrulama kapalıysa null. */
    public function siteKey(): ?string
    {
        return $this->verifier->enabled() ? $this->verifier->siteKey() : null;
    }

    /**
     * Bileşen betiğinin adresi. Herkese açık sayfa İçerik Güvenliği Politikası harici betiğe kapalıdır: bu kökenin ve çerçevesinin
     * `CSP_EXTRA_SCRIPT_SOURCES` / `CSP_EXTRA_FRAME_SOURCES` ile izinlenmesi gerekir (`config/ops.php`).
     */
    public function scriptUrl(): string
    {
        $url = config('site.forms.turnstile_script_url');

        return is_string($url) && str_starts_with($url, 'https://') ? $url : self::DEFAULT_SCRIPT_URL;
    }

    /** Doğrulama zorunlu ama yapılandırılmamış: form gönderimi reddedilmeli ve yönetici uyarılmalı. */
    public function misconfigured(): bool
    {
        return (bool) config('support.portal.require_turnstile') && ! $this->verifier->enabled();
    }

    /** Form betiksiz (düz POST) gönderilebilir mi? Bot doğrulaması betik gerektirir; açıkken ya da eksik yapılandırılmışken hayır. */
    public function allowsPlainSubmission(): bool
    {
        return ! $this->verifier->enabled() && ! $this->misconfigured();
    }

    /** Gönderim bot doğrulamasından geçti mi? */
    public function passes(?string $token, ?string $ip): bool
    {
        if ($this->misconfigured()) {
            return false;
        }

        return $this->verifier->verify($token, $ip)->passed;
    }
}
