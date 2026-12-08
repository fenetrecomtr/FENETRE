<?php

namespace App\Services\Comms\Mail;

use App\Enums\Comms\MessageEventType;

/**
 * Gelen kutusuna düşen geri dönüş iletilerini (RFC 3464 teslim durumu bildirimi ve RFC 5965 kötüye kullanım raporu)
 * ortak `MailEvent` olayına çevirir. Eşleştirme anahtarı, iade edilen özgün iletideki `X-Message-Ref` başlığıdır.
 * Durum sınıfı `5.x.x` sert, `4.x.x` yumuşak bounce demektir; `Feedback-Type: abuse` şikayettir. DSN değilse null.
 */
class DsnBounceParser
{
    public function parse(string $raw): ?MailEvent
    {
        $type = $this->type($raw);
        $ref = $this->match('/^X-Message-Ref:\s*([0-9A-Za-z]{26})\s*$/mi', $raw);

        $recipient = $this->recipient($raw);

        // Gerçek DSN'de `Final-Recipient` zorunludur; olmayan bounce, adres bastırmayı sahte raporla tetiklemeye açık olurdu.
        if ($type === null || $ref === null || ($recipient === null && $type !== MessageEventType::Complained)) {
            return null;
        }

        $detail = $this->match('/^Diagnostic-Code:\s*(?:[^;\r\n]+;\s*)?(.+)$/mi', $raw)
            ?? $this->match('/^Status:\s*(\d\.\d{1,3}\.\d{1,3})/mi', $raw);

        return new MailEvent(
            type: $type,
            eventId: 'dsn-'.sha1(($this->match('/^Message-ID:\s*(.+)$/mi', $raw) ?? $raw).'|'.$ref.'|'.mb_strtolower((string) $recipient)),
            messageRef: strtoupper($ref),
            detail: $detail,
            recipient: $recipient,
        );
    }

    /** Raporun bildirdiği alıcı adresi (`Final-Recipient: rfc822; ada@example.com`, yoksa `Original-Rcpt-To`). */
    private function recipient(string $raw): ?string
    {
        $value = $this->match('/^(?:Final-Recipient|Original-Recipient):\s*(?:[^;\r\n]+;\s*)?<?([^\s<>;]+)>?\s*$/mi', $raw)
            ?? $this->match('/^Original-Rcpt-To:\s*<?([^\s<>;]+)>?\s*$/mi', $raw);

        return $value !== null && str_contains($value, '@') ? $value : null;
    }

    private function type(string $raw): ?MessageEventType
    {
        if (preg_match('/^Feedback-Type:\s*(abuse|fraud)/mi', $raw) === 1) {
            return MessageEventType::Complained;
        }

        $status = $this->match('/^Status:\s*([245])\.\d{1,3}\.\d{1,3}/mi', $raw);

        return match ($status) {
            '5' => MessageEventType::BouncedHard,
            '4' => MessageEventType::BouncedSoft,
            default => null,
        };
    }

    private function match(string $pattern, string $subject): ?string
    {
        return preg_match($pattern, $subject, $matches) === 1 ? trim($matches[1]) : null;
    }
}
