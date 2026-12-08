<?php

namespace App\Services\Comms\Transport;

use Throwable;

/**
 * Sürücü hata iletilerini günlüğe yazılmadan önce temizler: adres içi kimlik bilgileri, uzun belirteçler
 * ve çok satırlı çıktı atılır, uzunluk sınırlanır. Gönderim kaydına sır sızmasın diye tek geçittir.
 */
final class ErrorMessage
{
    private const MAX_LENGTH = 300;

    public static function clean(Throwable|string $error): string
    {
        $text = $error instanceof Throwable ? $error::class.': '.$error->getMessage() : $error;

        $text = (string) preg_replace('#(https?|smtp|smtps)://[^\s/@]+@#i', '$1://[gizli]@', $text);
        $text = (string) preg_replace('/\b(password|passwd|secret|token|api[_-]?key|authorization)\b\s*[=:]\s*\S+/i', '$1=[gizli]', $text);
        $text = (string) preg_replace('/\b[A-Za-z0-9_\-]{32,}\b/', '[gizli]', $text);
        $text = trim((string) preg_replace('/\s+/', ' ', $text));

        return mb_substr($text, 0, self::MAX_LENGTH);
    }
}
