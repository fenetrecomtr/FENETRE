<?php

namespace App\Services\Comms\Mail;

use App\Enums\Comms\MessageEventType;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * Sağlayıcıdan bağımsız, imzalı JSON webhook adaptörü (`POST /hooks/comms/mail/generic`): kendi geri dönüş
 * işleyicisi (SMTP röle, özel betik) olan kurulumlar için belgelenmiş tek biçim.
 *
 * İmza: `X-Signature-Timestamp: <unix saniye>` ve `X-Signature: sha256=<HMAC-SHA256(secret, "<timestamp>.<ham gövde>")>`.
 * Zaman damgası `comms.hooks.tolerance_seconds` içinde olmalı (tekrar saldırısı penceresi); imza gövdeyi de kapsar.
 * Gövde şeması: `{"id": "<olay kimliği>", "event": "delivered|bounced_hard|bounced_soft|complained", "message_ref": "<X-Message-Ref>",
 * "recipient": "<adres>", "occurred_at": "<ISO 8601>", "reason": "<kısa neden>"}`. `id` yoksa gövde özeti kimlik olur.
 * Anahtar tanımlı değilse adaptör kapalıdır (her istek 401).
 */
class GenericMailEventParser implements MailEventParser
{
    /** Gövdedeki `event` değeri -> olay türü. */
    private const EVENTS = [
        'delivered' => MessageEventType::Delivered,
        'bounced_hard' => MessageEventType::BouncedHard,
        'bounced_soft' => MessageEventType::BouncedSoft,
        'complained' => MessageEventType::Complained,
    ];

    public function name(): string
    {
        return 'generic';
    }

    public function verify(Request $request): bool
    {
        $secret = (string) config('comms.hooks.generic.secret');
        $timestamp = (string) $request->header('X-Signature-Timestamp');
        $signature = (string) $request->header('X-Signature');

        if ($secret === '' || $timestamp === '' || ! ctype_digit($timestamp) || ! str_starts_with($signature, 'sha256=')) {
            return false;
        }

        if (abs(time() - (int) $timestamp) > (int) config('comms.hooks.tolerance_seconds', 300)) {
            return false;
        }

        // İmza gövdeyi de kapsar: gövde değişirse imza tutmaz. Aynı imzanın yeniden gelmesi (sağlayıcı yeniden denemesi)
        // zaman penceresi içinde kabul edilir ve olay defteri yinelemeyi eler.
        return hash_equals(hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret), substr($signature, 7));
    }

    public function parse(Request $request): array
    {
        $payload = $request->json()->all();
        $type = self::EVENTS[$this->text(Arr::get($payload, 'event')) ?? ''] ?? null;
        $ref = $this->text(Arr::get($payload, 'message_ref'));

        if ($type === null || $ref === null) {
            return [];
        }

        return [new MailEvent(
            type: $type,
            eventId: $this->text(Arr::get($payload, 'id')) ?? hash('sha256', $request->getContent()),
            messageRef: $ref,
            detail: $this->text(Arr::get($payload, 'reason')),
            occurredAt: $this->time(Arr::get($payload, 'occurred_at')),
            recipient: $this->text(Arr::get($payload, 'recipient')),
        )];
    }

    /** Yalnız dolu düz metin kabul edilir; dizi/nesne/boş değerler null olur. */
    private function text(mixed $value): ?string
    {
        return is_scalar($value) && (string) $value !== '' ? (string) $value : null;
    }

    /** Geçersiz tarih olayı düşürmez: zaman bilinmiyor sayılır. */
    private function time(mixed $value): ?Carbon
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (InvalidFormatException) {
            return null;
        }
    }
}
