<?php

namespace App\Services\Support\Inbound;

/**
 * Otomatik yanıt / sıçrama (bounce) / toplu posta tespiti. Bu iletilere talep açılmaz ve yanıt verilmez;
 * böylece iki otomatik sistem arasında sonsuz döngü oluşamaz (RFC 3834 ve yaygın üretici başlıkları).
 */
class AutoReplyDetector
{
    private const ROBOT_LOCAL_PARTS = ['mailer-daemon', 'postmaster', 'no-reply', 'noreply', 'do-not-reply', 'donotreply'];

    private const BULK_PRECEDENCE = ['bulk', 'junk', 'list', 'auto_reply'];

    public function isAutomatic(InboundMessage $message): bool
    {
        $autoSubmitted = strtolower(trim((string) $message->header('auto-submitted')));

        if ($autoSubmitted !== '' && $autoSubmitted !== 'no') {
            return true;
        }

        if (in_array(strtolower(trim((string) $message->header('precedence'))), self::BULK_PRECEDENCE, true)) {
            return true;
        }

        foreach (['x-autoreply', 'x-autorespond', 'x-auto-response-suppress', 'list-id', 'list-unsubscribe'] as $header) {
            if (trim((string) $message->header($header)) !== '') {
                return true;
            }
        }

        // Boş dönüş yolu (`<>`) sıçrama iletilerinin belirtecidir.
        if ($message->returnPath !== null && preg_match('/^<\s*>$/', trim($message->returnPath)) === 1) {
            return true;
        }

        if (str_contains(strtolower((string) $message->header('content-type')), 'multipart/report')) {
            return true;
        }

        $local = strstr($message->fromEmail, '@', true) ?: '';

        return in_array($local, self::ROBOT_LOCAL_PARTS, true);
    }
}
