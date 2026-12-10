<?php

namespace App\Services\Support\Inbound\Webhook;

use App\Models\Support\SupportMailbox;
use App\Services\Support\Inbound\Exceptions\UnparsableMessage;
use Illuminate\Http\Request;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Throwable;

/**
 * Sağlayıcının webhook yükünü tek ortak biçime, ham RFC 822 iletisine çevirir; böylece IMAP ile aynı işleme hattı
 * (`InboundEmailProcessor`) kullanılır. Mailgun ve genel sürücü zaten ham ileti taşır; Postmark'ın JSON'u yeniden kurulur.
 */
class WebhookPayloadReader
{
    /** Postmark başlıklarından yeniden kurulumda taşınan, işleme hattının okuduğu başlıklar. */
    private const POSTMARK_HEADERS = [
        'Message-ID', 'In-Reply-To', 'References', 'Authentication-Results', 'Auto-Submitted', 'Precedence',
        'X-Auto-Response-Suppress', 'X-Autoreply', 'X-Autorespond', 'Return-Path', 'Delivered-To', 'X-Original-To', 'List-Id',
    ];

    /** @throws UnparsableMessage */
    public function raw(SupportMailbox $mailbox, Request $request): string
    {
        return match ($mailbox->provider) {
            'mailgun' => $this->field((string) $request->input('body-mime', '')),
            'generic' => $this->generic($request),
            'postmark' => $this->postmark($request),
            default => throw UnparsableMessage::because('unknown_provider'),
        };
    }

    private function generic(Request $request): string
    {
        $base64 = (string) $request->json('raw_base64', '');
        $raw = $base64 !== '' ? base64_decode($base64, true) : (string) $request->json('raw', '');

        return $this->field($raw === false ? '' : $raw);
    }

    private function field(string $raw): string
    {
        if (trim($raw) === '') {
            throw UnparsableMessage::because('empty_payload');
        }

        return $raw;
    }

    private function postmark(Request $request): string
    {
        $payload = $request->json()->all();
        $from = $payload['FromFull']['Email'] ?? null;

        if (! is_string($from) || $from === '') {
            throw UnparsableMessage::because('no_sender');
        }

        try {
            $email = (new Email)
                ->from(new Address($from, (string) ($payload['FromFull']['Name'] ?? '')))
                ->subject((string) ($payload['Subject'] ?? ''));

            foreach (['to' => 'ToFull', 'cc' => 'CcFull'] as $method => $key) {
                foreach ((array) ($payload[$key] ?? []) as $recipient) {
                    if (is_array($recipient) && filled($recipient['Email'] ?? null)) {
                        $email->{$method}(new Address((string) $recipient['Email'], (string) ($recipient['Name'] ?? '')));
                    }
                }
            }

            if (filled($payload['TextBody'] ?? null)) {
                $email->text((string) $payload['TextBody']);
            }

            if (filled($payload['HtmlBody'] ?? null)) {
                $email->html((string) $payload['HtmlBody']);
            }

            $this->copyHeaders($email, (array) ($payload['Headers'] ?? []));

            foreach ((array) ($payload['Attachments'] ?? []) as $attachment) {
                $content = is_array($attachment) ? base64_decode((string) ($attachment['Content'] ?? ''), true) : false;

                if ($content !== false) {
                    $email->attach($content, (string) ($attachment['Name'] ?? 'attachment'), (string) ($attachment['ContentType'] ?? 'application/octet-stream'));
                }
            }

            return $email->toString();
        } catch (Throwable $exception) {
            throw UnparsableMessage::because(class_basename($exception), $exception);
        }
    }

    /** @param  array<int, mixed>  $headers */
    private function copyHeaders(Email $email, array $headers): void
    {
        $allowed = array_map('strtolower', self::POSTMARK_HEADERS);
        $seen = [];

        foreach ($headers as $header) {
            $name = is_array($header) ? (string) ($header['Name'] ?? '') : '';
            $value = is_array($header) ? trim((string) ($header['Value'] ?? '')) : '';

            // Başlık enjeksiyonuna karşı satır sonu taşıyan değerler atılır; tekrarlanan başlıkta ilki geçerlidir.
            $key = strtolower($name);

            if (! in_array($key, $allowed, true) || $value === '' || preg_match('/[\r\n]/', $value) === 1 || isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;

            try {
                $this->addHeader($email, $name, $value);
            } catch (Throwable) {
                // Biçimi bozuk tek bir başlık iletiyi düşürmez; o başlık atlanır.
            }
        }
    }

    /** Başlığı Symfony'nin beklediği türde ekler: kimlik başlıkları açılı parantezsiz, `Return-Path` yol başlığı, kalanı metin. */
    private function addHeader(Email $email, string $name, string $value): void
    {
        $headers = $email->getHeaders();

        match (strtolower($name)) {
            'message-id', 'in-reply-to' => $headers->addIdHeader($name, trim($value, '<> ')),
            'references' => $headers->addIdHeader($name, array_values(array_filter(array_map(fn (string $id): string => trim($id, '<> '), preg_split('/\s+/', $value) ?: [])))),
            // Boş yol (`<>`) sıçrama (bounce) iletisinin imzasıdır; yol başlığı boş kabul etmediğinden metin olarak korunur.
            'return-path' => trim($value, '<> ') === '' ? $headers->addTextHeader($name, '<>') : $headers->addPathHeader($name, trim($value, '<> ')),
            default => $headers->addTextHeader($name, $value),
        };
    }
}
