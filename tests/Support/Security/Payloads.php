<?php

namespace Tests\Support\Security;

/**
 * Güvenlik testlerinin saldırı yükleri ve sızıntı kalıpları. Tek yerde durur; her test aynı kümeyi kullanır,
 * yeni bir bypass keşfedildiğinde yalnız bu dosyaya satır eklenir.
 */
final class Payloads
{
    /** İşaretçi: bu dizge çıktıda KAÇIŞSIZ görünürse XSS vardır. */
    public const XSS_MARKER = 'xss-probe-7f3a';

    /** @return list<string> HTML/JS enjeksiyon yükleri (her biri işaretçi içerir). */
    public static function xss(): array
    {
        $marker = self::XSS_MARKER;

        return [
            "\"><img src=x onerror=alert('{$marker}')>",
            "<script>alert('{$marker}')</script>",
            "'><svg/onload=alert('{$marker}')>",
            "</textarea><script>alert('{$marker}')</script>",
            "javascript:alert('{$marker}')",
            "{{ '{$marker}' }}@php echo '{$marker}'; @endphp",
        ];
    }

    /** @return list<string> SQL enjeksiyon yükleri (filtre/arama/sıralama parametrelerine). */
    public static function sql(): array
    {
        return [
            "' OR '1'='1",
            '1; DROP TABLE users; --',
            "' UNION SELECT NULL,NULL,password FROM users --",
            "1' AND SLEEP(5) --",
            '%\' OR 1=1 --',
            'id`; SELECT 1; --',
            '\\',
            "\0",
        ];
    }

    /** @return array<string, string> Sunucu tarafı istek sahteciliği hedefleri: ad => adres. */
    public static function ssrfTargets(): array
    {
        return [
            'loopback' => 'https://127.0.0.1/hook',
            'loopback-name' => 'https://localhost/hook',
            'loopback-octal' => 'https://0177.0.0.1/hook',
            'loopback-decimal' => 'https://2130706433/hook',
            'private-10' => 'https://10.0.0.5/hook',
            'private-172' => 'https://172.16.4.4/hook',
            'private-192' => 'https://192.168.1.10/hook',
            'metadata' => 'https://169.254.169.254/latest/meta-data/',
            'cgnat' => 'https://100.64.0.1/hook',
            'ipv6-loopback' => 'https://[::1]/hook',
            'ipv6-ula' => 'https://[fd00::1]/hook',
            'ipv4-mapped' => 'https://[::ffff:127.0.0.1]/hook',
            'ipv4-mapped-meta' => 'https://[::ffff:169.254.169.254]/hook',
            'userinfo' => 'https://user:pass@example.com/hook',
            'file-scheme' => 'file:///etc/passwd',
            'gopher-scheme' => 'gopher://example.com/',
            'ftp-scheme' => 'ftp://example.com/hook',
            'odd-port' => 'https://example.com:22/hook',
        ];
    }

    /** @return list<string> Sırrı bir yanıtta/günlükte ele veren kalıplar (regex). */
    public static function leakPatterns(): array
    {
        return [
            '/-----BEGIN (?:RSA |EC |ENCRYPTED )?PRIVATE KEY-----/',
            '/\bsk_(?:live|test)_[A-Za-z0-9]{8,}/',
            '/\bwhsec_[A-Za-z0-9]{8,}/',
            '/\bAKIA[0-9A-Z]{16}\b/',
            '/\b(?:\d[ -]?){13,19}\b(?=.*(?:cvv|cvc|expiry))/i',
            '/base64:[A-Za-z0-9+\/]{40,}={0,2}/',
            '/^(?:DB_PASSWORD|APP_KEY|MAIL_PASSWORD|STRIPE_SECRET_KEY|IYZICO_SECRET_KEY)[ \t]*=[ \t]*(?!null\b)[^\s#]+/m',
        ];
    }

    /** @return list<string> Hata sayfasında bulunmaması gereken ayrıntı işaretleri. */
    public static function debugMarkers(): array
    {
        return ['Stack trace', 'vendor/laravel', 'Illuminate\\', 'SQLSTATE', '/Users/', 'DB_PASSWORD', 'APP_KEY', 'Whoops', 'ignition'];
    }
}
