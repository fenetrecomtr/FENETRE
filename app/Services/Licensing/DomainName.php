<?php

namespace App\Services\Licensing;

/** Alan adı biçimi ve normalizasyonu (ERP istemci sözleşmesindeki kuralla uyumlu). */
final class DomainName
{
    /** Şema, port ve yol içermeyen DNS adı; büyük/küçük harf duyarsız. */
    public const PATTERN = '/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)*$/iD';

    public const MAX_LENGTH = 190;

    /** Karşılaştırma ve saklama biçimi: küçük harf. Cevapta ise istekteki değer aynen yankılanır. */
    public static function normalize(string $domain): string
    {
        return strtolower($domain);
    }

    public static function isValid(string $domain): bool
    {
        return strlen($domain) <= self::MAX_LENGTH && preg_match(self::PATTERN, $domain) === 1;
    }
}
