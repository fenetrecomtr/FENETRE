<?php

namespace App\Services\Api;

/**
 * Günlüğe veya hata bağlamına yazılacak istek bilgisini maskeler. API günlüğü gövde/başlık SAKLAMAZ; bu sınıf,
 * beklenmeyen hata raporlarına eklenen istek özetinde de sırların (jeton, parola, anahtar) görünmemesini sağlar.
 */
final class RequestLogMasker
{
    /** Maskeleme yer tutucusu. */
    public const MASK = '[gizli]';

    /** Anahtar adında geçtiğinde değeri maskelenen sözcükler (küçük harf, kısmi eşleşme). */
    private const SENSITIVE_FRAGMENTS = ['authorization', 'cookie', 'password', 'passwd', 'secret', 'token', 'api-key', 'api_key', 'apikey', 'signature', 'credential', 'key'];

    /**
     * Başlıkları maskeler; hassas olmayan başlıklar olduğu gibi kalır.
     *
     * @param  array<string, mixed>  $headers
     * @return array<string, mixed>
     */
    public static function headers(array $headers): array
    {
        return self::mask($headers);
    }

    /**
     * Gövde/sorgu verisini özyinelemeli maskeler.
     *
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    public static function payload(array $data): array
    {
        return self::mask($data);
    }

    /** Yoldan sorgu dizesini ve parça kısmını atar; günlüğe yalnız yol girer. */
    public static function path(string $uri): string
    {
        $path = parse_url($uri, PHP_URL_PATH);

        return mb_substr(is_string($path) && $path !== '' ? $path : '/', 0, 255);
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    private static function mask(array $data): array
    {
        $masked = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && self::isSensitive($key)) {
                $masked[$key] = self::MASK;
            } elseif (is_array($value)) {
                $masked[$key] = self::mask($value);
            } else {
                $masked[$key] = $value;
            }
        }

        return $masked;
    }

    private static function isSensitive(string $key): bool
    {
        $lower = strtolower($key);

        foreach (self::SENSITIVE_FRAGMENTS as $fragment) {
            if (str_contains($lower, $fragment)) {
                return true;
            }
        }

        return false;
    }
}
