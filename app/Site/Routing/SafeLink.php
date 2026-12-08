<?php

namespace App\Site\Routing;

/**
 * Bağlantı hedefi güvenliğinin tek noktası: yalnız site içi yol (`/yol`), sayfa içi bağ (`#`), `http(s)`,
 * `mailto` ve `tel`. `javascript:`, `data:`, protokol-göreli (`//alan`, `/\alan`) ve kimlik bilgili
 * (`http://kullanici@alan`) adresler reddedilir. Doğrulama kuralı, menü ve duyuru/CTA çizimi bunu ortak kullanır.
 */
final class SafeLink
{
    public static function isAllowed(string $url): bool
    {
        $url = trim($url);

        if (SafeInternalPath::isSafe($url) || (str_starts_with($url, '#') && preg_match('/[\x00-\x1F\x7F]/', $url) !== 1)) {
            return true;
        }

        return preg_match('#^(https?://[^\s/@?\#]+(?:[/?\#]\S*)?|mailto:[^\s]+|tel:\+?[0-9\s().-]+)$#i', $url) === 1;
    }

    /** Güvenliyse kırpılmış adres, değilse null. */
    public static function clean(?string $url): ?string
    {
        $url = trim((string) $url);

        return $url !== '' && self::isAllowed($url) ? $url : null;
    }
}
