<?php

namespace App\Services\Support\Inbound\Webhook;

use App\Models\Support\SupportMailbox;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Gelen-posta webhook isteğinin gerçekliğini doğrular. Sağlayıcıya göre kalıp:
 *
 * - `postmark`: HTTP Basic kimlik doğrulaması; parola = kutunun webhook anahtarı.
 * - `mailgun`: `HMAC-SHA256(anahtar, timestamp . token)` imzası; zaman toleransı + token tekrar koruması.
 * - `generic`: `X-Signature = hex(HMAC-SHA256(anahtar, X-Timestamp . "." . gövde))`; zaman toleransı + imza tekrar koruması.
 *
 * Tüm karşılaştırmalar sabit zamanlıdır. Anahtar hiçbir yanıta ya da günlüğe yazılmaz.
 */
class InboundWebhookVerifier
{
    public function verify(SupportMailbox $mailbox, Request $request): bool
    {
        $secret = (string) $mailbox->webhook_secret;

        if ($secret === '') {
            return false;
        }

        return match ($mailbox->provider) {
            'postmark' => $this->postmark($secret, $request),
            'mailgun' => $this->mailgun($secret, $request),
            'generic' => $this->generic($secret, $request),
            default => false,
        };
    }

    private function postmark(string $secret, Request $request): bool
    {
        $password = $request->getPassword();

        return is_string($password) && hash_equals($secret, $password);
    }

    private function mailgun(string $secret, Request $request): bool
    {
        $timestamp = (string) $request->input('timestamp', '');
        $token = (string) $request->input('token', '');
        $signature = strtolower((string) $request->input('signature', ''));

        if ($timestamp === '' || $token === '' || $signature === '' || ! $this->fresh($timestamp)) {
            return false;
        }

        if (! hash_equals(hash_hmac('sha256', $timestamp.$token, $secret), $signature)) {
            return false;
        }

        return $this->firstUse('mailgun:'.$token);
    }

    private function generic(string $secret, Request $request): bool
    {
        $timestamp = (string) $request->header('X-Timestamp', '');
        $signature = strtolower((string) $request->header('X-Signature', ''));

        if ($timestamp === '' || $signature === '' || ! $this->fresh($timestamp)) {
            return false;
        }

        if (! hash_equals(hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret), $signature)) {
            return false;
        }

        return $this->firstUse('generic:'.$signature);
    }

    /** Zaman damgası, izin verilen sapma içinde mi? */
    private function fresh(string $timestamp): bool
    {
        return ctype_digit($timestamp) && abs(now()->getTimestamp() - (int) $timestamp) <= (int) config('support.webhook.tolerance_seconds');
    }

    /** Aynı imza/token ikinci kez kabul edilmez (tekrar saldırısı). */
    private function firstUse(string $key): bool
    {
        return Cache::add('support:inbound:replay:'.hash('sha256', $key), 1, (int) config('support.webhook.tolerance_seconds') * 2);
    }
}
