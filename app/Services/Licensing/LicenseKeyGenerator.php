<?php

namespace App\Services\Licensing;

/**
 * Lisans anahtarı üretimi ve özeti. Anahtar 25 karakterlik Crockford base32 dizisidir (5x5, tire ayraçlı);
 * CSPRNG kaynaklı, yaklaşık 125 bit entropi taşır. Marka veya ön ek içermez.
 */
final class LicenseKeyGenerator
{
    /** Karışabilecek harfleri (I, L, O, U) içermeyen 32 karakterlik alfabe. */
    private const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    private const GROUPS = 5;

    private const GROUP_LENGTH = 5;

    public function generate(): string
    {
        $bytes = random_bytes(self::GROUPS * self::GROUP_LENGTH);
        $characters = '';

        foreach (str_split($bytes) as $byte) {
            // 256 değer 32 karaktere eşit bölündüğünden (mod 32) eşleme yanlılık (bias) üretmez.
            $characters .= self::ALPHABET[ord($byte) & 31];
        }

        return implode('-', str_split($characters, self::GROUP_LENGTH));
    }

    /** Dize, üretilen anahtarın biçimine (5x5 Crockford base32, tire ayraçlı) uyuyor mu? Geçerliliği değil yalnız biçimi denetler. */
    public function looksValid(string $key): bool
    {
        return preg_match('/^[0-9A-HJKMNP-TV-Z]{5}(-[0-9A-HJKMNP-TV-Z]{5}){4}\z/D', $key) === 1;
    }

    /** ERP istemcisinin hesapladığı özetle birebir aynıdır: ham dizenin SHA-256 değeri (normalizasyon yok). */
    public function hash(string $key): string
    {
        return hash('sha256', $key);
    }

    /** Listede gösterilen ipucu: anahtarın son grubu. */
    public function hint(string $key): string
    {
        return substr($key, -self::GROUP_LENGTH);
    }
}
