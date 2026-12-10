<?php

namespace App\Services\Billing\Checkout;

use App\Services\Api\Turnstile\TurnstileVerifier as SiteverifyClient;
use App\Site\Forms\FormCaptcha;
use Illuminate\Support\Facades\Log;

/**
 * Cloudflare Turnstile sunucu doğrulaması. Anahtarlar `config('billing.checkout.turnstile')` altından okunur.
 * Anahtarlar yoksa doğrulama yalnız zorunlu değilse (`required`: üretimde varsayılan zorunlu) kapalı sayılır; zorunluyken
 * anahtar unutulmuşsa form her isteği reddeder ve yöneticiye kritik günlük düşer (bot koruması sessizce kapanmaz).
 * Doğrulama açıkken ağ hatası da ret sayılır (güvenli taraf). `siteverify` çağrısı, alan adı denetimi ve yeniden deneme
 * API doğrulayıcısıyla ortak çekirdekte yapılır (`App\Services\Api\Turnstile\TurnstileVerifier::confirm`); bu sınıf yalnız
 * ödeme akışının yapılandırma ağacını ve zorunluluk kuralını taşır.
 */
final class TurnstileVerifier
{
    public function __construct(private readonly SiteverifyClient $siteverify) {}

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
        return FormCaptcha::configuredScriptUrl();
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

        // Güvenli taraf: Cloudflare'e ulaşılamazsa ödeme formu reddeder.
        return $this->siteverify->confirm((string) $this->secret(), $token, $ip, null, 'closed')->passed;
    }

    private function secret(): ?string
    {
        $secret = config('billing.checkout.turnstile.secret_key');

        return is_string($secret) && $secret !== '' ? $secret : null;
    }
}
