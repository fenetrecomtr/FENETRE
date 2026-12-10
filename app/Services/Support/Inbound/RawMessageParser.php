<?php

namespace App\Services\Support\Inbound;

use App\Services\Support\Inbound\Exceptions\UnparsableMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Throwable;
use Webklex\PHPIMAP\Message;

/**
 * Ham RFC 822 iletisini `InboundMessage` biçimine çevirir: MIME ağacı (çok parçalı, kodlamalar, ekler) `webklex/php-imap`
 * ile çözülür; başlıklar (otomatik yanıt, döngü ve iş parçacığı denetimleri için) ham başlık bloğundan okunur.
 */
class RawMessageParser
{
    /**
     * @throws UnparsableMessage
     */
    public function parse(string $raw): InboundMessage
    {
        $raw = ltrim($raw, "\r\n");

        if (! preg_match("/\r?\n\r?\n/", $raw)) {
            throw UnparsableMessage::because('no_header_body_separator');
        }

        try {
            $message = Message::fromString($raw);
        } catch (Throwable $exception) {
            throw UnparsableMessage::because(class_basename($exception), $exception);
        }

        $headers = $this->headers($raw);
        $from = $this->firstAddress($headers['from'] ?? '');

        if ($from === null) {
            throw UnparsableMessage::because('no_sender');
        }

        $text = $this->safe(fn (): string => $message->getTextBody());
        $html = $this->safe(fn (): string => $message->getHTMLBody());

        return new InboundMessage(
            messageId: $this->messageId($headers['message-id'] ?? '') ?? $this->syntheticId($raw),
            fromEmail: $from['email'],
            fromName: $from['name'],
            subject: $this->cleanLine($this->decodeMime($headers['subject'] ?? '')),
            text: $text,
            html: $html !== '' ? $html : null,
            receivedAt: $this->date($headers['date'] ?? null),
            to: $this->addresses($headers['to'] ?? ''),
            cc: $this->addresses($headers['cc'] ?? ''),
            inReplyTo: $this->messageId($headers['in-reply-to'] ?? ''),
            references: $this->messageIds($headers['references'] ?? ''),
            headers: $headers,
            attachments: $this->attachments($message),
            returnPath: $headers['return-path'] ?? null,
        );
    }

    /**
     * Başlık bloğunu katlamadan çıkarıp küçük harfli ada göre döndürür (tekrarlanan başlıkta ilk değer geçerlidir).
     *
     * @return array<string, string>
     */
    private function headers(string $raw): array
    {
        $block = (preg_split("/\r?\n\r?\n/", $raw, 2) ?: [$raw])[0];
        $unfolded = preg_replace("/\r?\n[ \t]+/", ' ', $block) ?? $block;
        $headers = [];

        foreach (preg_split("/\r?\n/", $unfolded) ?: [] as $line) {
            if (! str_contains($line, ':')) {
                continue;
            }

            [$name, $value] = explode(':', $line, 2);
            $name = strtolower(trim($name));

            if ($name !== '' && ! isset($headers[$name])) {
                $headers[$name] = trim($value);
            }
        }

        return $headers;
    }

    /** @return array{email: string, name: string|null}|null */
    private function firstAddress(string $header): ?array
    {
        foreach ($this->addressList($header) as $address) {
            return $address;
        }

        return null;
    }

    /** @return list<string> */
    private function addresses(string $header): array
    {
        return array_values(array_unique(array_map(fn (array $address): string => $address['email'], $this->addressList($header))));
    }

    /** @return list<array{email: string, name: string|null}> */
    private function addressList(string $header): array
    {
        if (trim($header) === '') {
            return [];
        }

        $found = [];

        // "Ad" <adres> ve çıplak adres biçimleri; virgül içeren tırnaklı adları bölmemek için tek geçişte taranır.
        preg_match_all('/(?:"([^"]*)"|([^,<>"]*?))\s*<([^<>\s]+@[^<>\s]+)>|([^\s,<>"]+@[^\s,<>"]+)/u', $header, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $email = strtolower(trim(($match[3] ?? '') !== '' ? $match[3] : ($match[4] ?? '')));

            if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                continue;
            }

            $name = trim((($match[1] ?? '') !== '' ? $match[1] : ($match[2] ?? '')));
            $found[] = ['email' => $email, 'name' => $name !== '' ? $this->cleanLine($this->decodeMime($name)) : null];
        }

        return $found;
    }

    private function messageId(string $value): ?string
    {
        return $this->messageIds($value)[0] ?? null;
    }

    /** @return list<string> */
    private function messageIds(string $value): array
    {
        preg_match_all('/<([^<>\s]{1,250})>/', $value, $matches);
        $ids = $matches[1];

        // Açılı parantezsiz tek kimlik (bazı sunucular) da kabul edilir.
        if ($ids === [] && preg_match('/^[^\s<>]{1,250}$/', trim($value)) === 1) {
            $ids = [trim($value)];
        }

        return array_values(array_unique($ids));
    }

    /** `Message-ID` taşımayan ileti için içerikten türeyen kararlı kimlik (aynı ileti tekrar gelirse yinelenen sayılır). */
    private function syntheticId(string $raw): string
    {
        return 'generated.'.hash('sha256', $raw).'@inbound.invalid';
    }

    private function date(?string $value): Carbon
    {
        try {
            $date = $value !== null && $value !== '' ? Carbon::parse($value) : null;
        } catch (Throwable) {
            $date = null;
        }

        // Gelecekteki veya geçersiz tarih sahtedir; alınma zamanı kullanılır.
        return $date === null || $date->isFuture() ? now() : $date;
    }

    /** MIME kodlu başlığı (`=?UTF-8?B?...?=`) UTF-8'e çevirir. */
    private function decodeMime(string $value): string
    {
        if (! str_contains($value, '=?')) {
            return $value;
        }

        $decoded = iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');

        return $decoded === false ? $value : $decoded;
    }

    /** Başlık enjeksiyonuna karşı satır sonu ve denetim karakterlerini atar. */
    private function cleanLine(string $value): string
    {
        // Geçersiz UTF-8 `/u` desenini düşürür; önce dizge geçerli hale getirilir ki denetim karakterleri asla kalmasın.
        $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8');

        return trim(preg_replace('/[\x00-\x1F\x7F\x{2028}\x{2029}]+/u', ' ', $value) ?? '');
    }

    /** @return list<InboundAttachment> */
    private function attachments(Message $message): array
    {
        $attachments = [];

        foreach ($message->getAttachments() as $attachment) {
            $name = $this->safe(fn (): string => (string) $attachment->getName());
            $attachments[] = new InboundAttachment(
                filename: $name !== '' ? $this->cleanLine($this->decodeMime($name)) : 'attachment-'.Str::lower(Str::random(6)),
                content: (string) $attachment->getContent(),
                declaredMime: $attachment->getMimeType(),
            );
        }

        return $attachments;
    }

    /** Bozuk parça tek bir alanı boşaltır, tüm iletiyi düşürmez. */
    private function safe(callable $callback): string
    {
        try {
            return (string) $callback();
        } catch (Throwable) {
            return '';
        }
    }
}
