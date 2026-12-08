<?php

namespace App\Services\Api\Turnstile;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Cloudflare Turnstile sunucu tarafı doğrulaması (yalnız Laravel `Http` istemcisi; ek paket yok).
 *
 * Her jeton tek kullanımlıktır ve sonuç önbelleğe alınmaz. Doğrulama: `siteverify` yanıtı başarılı, `hostname` beklenen
 * alan adlarından biri ve (verildiyse) `action` eşleşmeli. Yapılandırma `config('api.turnstile')` altındadır; gizli anahtar
 * yalnız ortam/ayardan gelir, günlüğe ve hata metnine yazılmaz.
 *
 * Kapalıysa (`enabled=false`) doğrulama atlanır ve başarılı sayılır. Cloudflare'e ulaşılamazsa `fail_mode` belirler:
 * `closed` (varsayılan) reddeder, `open` geçirir; giriş akışı kendi eşik mantığını `unreachable` bayrağıyla uygular.
 */
class TurnstileVerifier
{
    /** Doğrulama uç noktası. */
    public const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    private const TIMEOUT_SECONDS = 5;

    public function enabled(): bool
    {
        return (bool) config('api.turnstile.enabled', false);
    }

    /** Bileşen için herkese açık site anahtarı; yoksa null (widget çizilmez). */
    public function siteKey(): ?string
    {
        $key = config('api.turnstile.site_key');

        return is_string($key) && $key !== '' ? $key : null;
    }

    /**
     * @param  string|null  $action  Beklenen `action` değeri; null ise karşılaştırılmaz.
     */
    public function verify(?string $token, ?string $ip, ?string $action = null): TurnstileResult
    {
        if (! $this->enabled()) {
            return TurnstileResult::passed();
        }

        $secret = config('api.turnstile.secret_key');

        if (! is_string($secret) || $secret === '') {
            return $this->unreachableResult();
        }

        if ($token === null || $token === '' || strlen($token) > 2048) {
            return TurnstileResult::failed('missing_token');
        }

        try {
            $response = Http::asForm()
                ->timeout(self::TIMEOUT_SECONDS)
                ->retry(1, 200, throw: false)
                ->post(self::VERIFY_URL, array_filter([
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $ip,
                ]));
        } catch (ConnectionException) {
            return $this->unreachableResult();
        }

        if (! $response->successful()) {
            return $this->unreachableResult();
        }

        /** @var array<string, mixed> $body */
        $body = (array) $response->json();

        if (($body['success'] ?? false) !== true) {
            /** @var list<string> $codes */
            $codes = array_values(array_filter((array) ($body['error-codes'] ?? []), 'is_string'));

            return TurnstileResult::failed('rejected', $codes);
        }

        if (! $this->hostnameAllowed((string) ($body['hostname'] ?? ''))) {
            return TurnstileResult::failed('hostname_mismatch');
        }

        if ($action !== null && ($body['action'] ?? null) !== $action) {
            return TurnstileResult::failed('action_mismatch');
        }

        return TurnstileResult::passed();
    }

    /** Ulaşılamadığında hata kipi: `open` ise geçirir, aksi halde `unreachable` ile reddeder. */
    private function unreachableResult(): TurnstileResult
    {
        return config('api.turnstile.fail_mode', 'closed') === 'open' ? TurnstileResult::passed() : TurnstileResult::unreachable();
    }

    /**
     * Beklenen alan adları: yapılandırmadaki liste; boşsa uygulama adresinin alan adı.
     */
    private function hostnameAllowed(string $hostname): bool
    {
        /** @var list<string> $expected */
        $expected = array_values(array_filter((array) config('api.turnstile.expected_hostnames', []), 'is_string'));

        if ($expected === []) {
            $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
            $expected = is_string($appHost) ? [$appHost] : [];
        }

        return in_array(strtolower($hostname), array_map('strtolower', $expected), true);
    }
}
