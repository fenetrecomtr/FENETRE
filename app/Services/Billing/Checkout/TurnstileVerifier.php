<?php

namespace App\Services\Billing\Checkout;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Cloudflare Turnstile sunucu doğrulaması. Anahtarlar `config('billing.checkout.turnstile')` altından okunur.
 * Anahtarlar yoksa doğrulama yalnız zorunlu değilse (`required`: üretimde varsayılan zorunlu) kapalı sayılır; zorunluyken
 * anahtar unutulmuşsa form her isteği reddeder ve yöneticiye kritik günlük düşer (bot koruması sessizce kapanmaz).
 * Doğrulama açıkken ağ hatası da ret sayılır (güvenli taraf).
 */
final class TurnstileVerifier
{
    private const DEFAULT_VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    /** Bileşen betiğinin varsayılan adresi; site formlarıyla ortak `config('site.forms.turnstile_script_url')` ile değiştirilebilir. */
    private const DEFAULT_SCRIPT_URL = 'https://challenges.cloudflare.com/turnstile/v0/api.js';

    public function enabled(): bool
    {
        return filled($this->siteKey()) && filled($this->secret());
    }

    /** Sayfaya yerleştirilecek herkese açık site anahtarı. */
    public function siteKey(): ?string
    {
        $key = config('billing.checkout.turnstile.site_key');

        return is_string($key) && $key !== '' ? $key : null;
    }

    /**
     * Bileşen betiğinin adresi. Genel site İçerik Güvenliği Politikası harici betiğe kapalıdır: bu kökenin ve çerçevesinin
     * `CSP_EXTRA_SCRIPT_SOURCES` / `CSP_EXTRA_FRAME_SOURCES` ile izinlenmesi gerekir (`config/ops.php`).
     */
    public function scriptUrl(): string
    {
        $url = config('site.forms.turnstile_script_url');

        return is_string($url) && str_starts_with($url, 'https://') ? $url : self::DEFAULT_SCRIPT_URL;
    }

    /** Doğrulama zorunlu ama anahtarlar eksik mi? (yapılandırma hatası; form kapalı kalır) */
    public function misconfigured(): bool
    {
        return ! $this->enabled() && (bool) config('billing.checkout.turnstile.required');
    }

    public function passes(?string $token, ?string $ip): bool
    {
        if ($this->misconfigured()) {
            Log::critical('billing.turnstile_misconfigured');

            return false;
        }

        if (! $this->enabled()) {
            return true;
        }

        if ($token === null || $token === '') {
            return false;
        }

        try {
            $response = Http::asForm()->timeout(5)->post((string) config('billing.checkout.turnstile.verify_url', self::DEFAULT_VERIFY_URL), array_filter([
                'secret' => $this->secret(),
                'response' => $token,
                'remoteip' => $ip,
            ]));
        } catch (ConnectionException) {
            return false;
        }

        return $response->successful() && $response->json('success') === true;
    }

    private function secret(): ?string
    {
        $secret = config('billing.checkout.turnstile.secret_key');

        return is_string($secret) && $secret !== '' ? $secret : null;
    }
}
