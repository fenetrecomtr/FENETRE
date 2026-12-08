<?php

namespace App\Services\Comms\Mail;

use App\Enums\Comms\MessageEventType;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Mailgun webhook adaptörü. İmza: `HMAC-SHA256(signing_key, timestamp.token)` onaltılık özeti; zaman damgası
 * `comms.hooks.tolerance_seconds` içinde olmalı ve belirteç yalnız ilk görüldüğü gövdeyle kullanılabilir (tekrar saldırısı). `permanent` başarısızlık sert, `temporary` yumuşak bounce'tur.
 */
class MailgunEventParser implements MailEventParser
{
    public function name(): string
    {
        return 'mailgun';
    }

    public function verify(Request $request): bool
    {
        $key = (string) config('comms.hooks.mailgun.signing_key');
        $signature = (array) $request->input('signature', []);
        $timestamp = (string) ($signature['timestamp'] ?? '');
        $token = (string) ($signature['token'] ?? '');

        if ($key === '' || $timestamp === '' || $token === '' || ! ctype_digit($timestamp)) {
            return false;
        }

        if (abs(time() - (int) $timestamp) > (int) config('comms.hooks.tolerance_seconds', 300)) {
            return false;
        }

        if (! hash_equals(hash_hmac('sha256', $timestamp.$token, $key), (string) ($signature['signature'] ?? ''))) {
            return false;
        }

        // İmza gövdeyi kapsamaz: yakalanan imza başka gövdeyle yeniden oynatılmasın diye belirteç ilk görülen gövdeye bağlanır.
        // Aynı gövdeyle tekrar (sağlayıcı yeniden denemesi) kabul edilir; olay defteri onu yineleme olarak eler.
        $cacheKey = 'comms.hook.mailgun.token.'.hash('sha256', $token);
        $bodyHash = hash('sha256', $request->getContent());
        Cache::add($cacheKey, $bodyHash, (int) config('comms.hooks.tolerance_seconds', 300) * 2);

        return hash_equals((string) Cache::get($cacheKey), $bodyHash);
    }

    public function parse(Request $request): array
    {
        // İmza doğrulanmış olsa bile sağlayıcı verisi beklenmedik tipte gelebilir: her alan tip denetimiyle okunur.
        $data = $request->input('event-data');
        $data = is_array($data) ? $data : [];
        $id = Arr::get($data, 'id');
        $type = $this->type((string) Arr::get($data, 'event', ''), (string) Arr::get($data, 'severity', ''));

        if ($type === null || ! is_scalar($id) || (string) $id === '') {
            return [];
        }

        $timestamp = Arr::get($data, 'timestamp');

        return [new MailEvent(
            type: $type,
            eventId: (string) $id,
            messageRef: $this->text(Arr::get($data, 'user-variables.message_ref')),
            providerMessageId: $this->text(Arr::get($data, 'message.headers.message-id')),
            detail: $this->text(Arr::get($data, 'delivery-status.description')) ?? $this->text(Arr::get($data, 'delivery-status.message')),
            occurredAt: is_numeric($timestamp) ? Carbon::createFromTimestamp((float) $timestamp) : null,
        )];
    }

    /** Yalnız dolu düz metin kabul edilir; dizi/nesne/boş değerler null olur. */
    private function text(mixed $value): ?string
    {
        return is_scalar($value) && (string) $value !== '' ? (string) $value : null;
    }

    private function type(string $event, string $severity): ?MessageEventType
    {
        return match ($event) {
            'delivered' => MessageEventType::Delivered,
            'failed' => $severity === 'permanent' ? MessageEventType::BouncedHard : MessageEventType::BouncedSoft,
            'complained' => MessageEventType::Complained,
            default => null,
        };
    }
}
