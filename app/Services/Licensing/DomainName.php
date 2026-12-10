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

    /** Genel adlandırma ağında sahibi olunamayan yerel/özel ad uzantıları (RFC 6761/6762 ve yaygın iç ağ ekleri). */
    private const RESERVED_SUFFIXES = ['localhost', 'local', 'localdomain', 'internal', 'invalid', 'home.arpa'];

    /**
     * Lisans bağlamaya uygun olmayan ad mı? Alan adı istemcinin beyanıdır ve etkin bağ tüm lisanslar arasında tekildir;
     * `localhost`, IP biçimleri (kısaltılmış/onaltılı dahil), tek etiketli adlar ve yerel uzantılar bağlanırsa başka bir
     * lisans bu adı kullanamazdı. Bu adlar etkinleştirmede reddedilir.
     */
    public static function isReserved(string $domain): bool
    {
        $domain = rtrim(self::normalize($domain), '.');

        // Tek etiketli ad ya da her etiketi sayı/onaltılık sayı olan ad (`127.1`, `0x7f.1`, `0177.0.0.1`): çözümleyici IP'ye çevirir.
        if (! str_contains($domain, '.') || preg_match('/^(0x[0-9a-f]+|\d+)(\.(0x[0-9a-f]+|\d+))*$/', $domain) === 1) {
            return true;
        }

        foreach (self::RESERVED_SUFFIXES as $suffix) {
            if ($domain === $suffix || str_ends_with($domain, '.'.$suffix)) {
                return true;
            }
        }

        return false;
    }

    /** İstek doğrulamasında kullanılan kural: biçim geçerli olsa bile ayrılmış adlar reddedilir. */
    public static function bindableRule(): \Closure
    {
        return static function (string $attribute, mixed $value, \Closure $fail): void {
            if (is_string($value) && self::isReserved($value)) {
                $fail('reserved');
            }
        };
    }

    public static function isValid(string $domain): bool
    {
        return strlen($domain) <= self::MAX_LENGTH && preg_match(self::PATTERN, $domain) === 1;
    }
}
