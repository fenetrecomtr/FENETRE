<?php

namespace App\Site\Forms;

use App\Services\Api\Turnstile\TurnstileVerifier;
use App\Site\Settings\SiteSettings;
use Illuminate\Http\Request;

/**
 * Site formlarının bot koruması (Cloudflare Turnstile). Panelden açık (`forms_captcha_enabled`) VE Turnstile
 * ortam anahtarları tanımlıysa zorunludur; anahtarlar yalnız ortamdan gelir (`config/api.php`). Doğrulayıcı
 * API tarafıyla ortaktır (zaman aşımı, hata kipi, beklenen alan adı denetimi orada).
 */
final class FormCaptcha
{
    /** Turnstile bileşeninin gönderdiği form alanı. */
    public const FIELD = 'cf-turnstile-response';

    /** Turnstile bileşen betiğinin varsayılan adresi (tek kaynak); `config('site.forms.turnstile_script_url')` ile değiştirilebilir. */
    public const DEFAULT_SCRIPT_URL = 'https://challenges.cloudflare.com/turnstile/v0/api.js';

    public function __construct(
        private readonly SiteSettings $settings,
        private readonly TurnstileVerifier $verifier,
    ) {}

    /** Bot koruması bu formlar için etkin mi? */
    public function enabled(): bool
    {
        return $this->settings->forms_captcha_enabled && $this->verifier->enabled() && $this->verifier->siteKey() !== null;
    }

    /** Bileşen için herkese açık site anahtarı (etkin değilse null: bileşen çizilmez). */
    public function siteKey(): ?string
    {
        return $this->enabled() ? $this->verifier->siteKey() : null;
    }

    /**
     * Bileşen betiğinin adresi. Site İçerik Güvenliği Politikası harici betiğe kapalıdır: bu kökenin ve çerçevesinin
     * `CSP_EXTRA_SCRIPT_SOURCES` / `CSP_EXTRA_FRAME_SOURCES` ile izinlenmesi gerekir (`config/ops.php`).
     */
    public function scriptUrl(): string
    {
        return self::configuredScriptUrl();
    }

    /**
     * Yapılandırılmış betik adresi; yalnız https kabul edilir, aksi halde varsayılan döner. Site formları, destek portalı,
     * ödeme formu ve İçerik Güvenliği Politikası aynı adresi bu tek noktadan okur.
     */
    public static function configuredScriptUrl(): string
    {
        $url = config('site.forms.turnstile_script_url');

        return is_string($url) && str_starts_with($url, 'https://') ? $url : self::DEFAULT_SCRIPT_URL;
    }

    /** Gönderilen Turnstile yanıtı geçerli mi? (Etkin değilse her zaman geçerli.) */
    public function passes(Request $request): bool
    {
        if (! $this->enabled()) {
            return true;
        }

        return $this->verifier->verify((string) $request->input(self::FIELD), $request->ip())->passed;
    }
}
