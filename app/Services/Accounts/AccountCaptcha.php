<?php

namespace App\Services\Accounts;

use App\Services\Billing\Checkout\TurnstileVerifier;
use App\Site\Forms\FormCaptcha;
use Illuminate\Http\Request;

/**
 * Hesap formlarının bot doğrulaması (sitedeki Turnstile anahtarları). Kayıt, parola ve yeniden gönderim formlarında
 * anahtar tanımlıysa her zaman, zorunlu olup eksikse form kapalı. Giriş formunda yalnız aynı IP'den ya da aynı e-postaya yönelik
 * hatalı denemeler biriktikten sonra istenir; böylece giriş betiksiz çalışır ve yapılandırma hatası kimseyi dışarıda bırakmaz.
 */
final class AccountCaptcha
{
    public function __construct(
        private readonly TurnstileVerifier $verifier,
        private readonly FormCaptcha $captcha,
        private readonly AccountThrottle $throttle,
    ) {}

    /** @return array{siteKey: string|null, scriptUrl: string, closed: bool} */
    public function forForm(): array
    {
        return [
            'siteKey' => $this->verifier->enabled() ? $this->verifier->siteKey() : null,
            'scriptUrl' => $this->captcha->scriptUrl(),
            'closed' => $this->verifier->misconfigured(),
        ];
    }

    /** @return array{siteKey: string|null, scriptUrl: string, closed: bool} */
    public function forLogin(Request $request): array
    {
        $required = $this->requiredAtLogin($request);

        return [...$this->forForm(), 'siteKey' => $required ? $this->verifier->siteKey() : null, 'closed' => false];
    }

    public function passes(Request $request): bool
    {
        return $this->verifier->passes($this->token($request), $request->ip());
    }

    public function passesLogin(Request $request): bool
    {
        return ! $this->requiredAtLogin($request) || $this->passes($request);
    }

    private function requiredAtLogin(Request $request): bool
    {
        // Hatalı denemeden dönen sayfada e-posta `old()` ile gelir; böylece bileşen, doğrulamayı isteyen kayda göre çizilir.
        $email = $request->input('email') ?? $request->old('email');

        return $this->verifier->enabled() && $this->throttle->suspicious($request->ip(), is_string($email) ? $email : null);
    }

    private function token(Request $request): ?string
    {
        $token = $request->input('cf-turnstile-response');

        return is_string($token) ? $token : null;
    }
}
