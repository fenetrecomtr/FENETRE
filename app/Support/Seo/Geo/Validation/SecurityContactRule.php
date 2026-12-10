<?php

namespace App\Support\Seo\Geo\Validation;

use App\Support\Seo\Geo\Generators\SecurityTxtGenerator;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * security.txt `Contact` değeri (RFC 9116): yalnızca mailto:, tel: ve https:// URI'leri; satır sonu veya boşluk içeremez.
 * Her şemanın gövdesi de doğrulanır (geçerli e-posta, telefon biçimi, ana makineli https adresi).
 * Çıplak e-posta ve telefon girdileri üretimdeki gibi önce mailto:/tel: biçimine çevrilir.
 */
final class SecurityContactRule implements ValidationRule
{
    private const PATTERN = '/\A(?:mailto:|tel:|https:\/\/)[^\s\x00-\x1F\x7F]+\z/D';

    /** RFC 3966 telefon URI'si: isteğe bağlı artı, rakamla başlayan en az üç karakter (rakam, nokta, tire, parantez). */
    private const PHONE_PATTERN = '/\A\+?[0-9][0-9().\-]{2,}\z/D';

    public static function isValid(string $contact): bool
    {
        $uri = SecurityTxtGenerator::contactUri($contact);

        if (preg_match(self::PATTERN, $uri) !== 1) {
            return false;
        }

        // Düz metin (örn. tarih) "tel:" ön ekiyle geçerli görünmesin: her şemanın gövdesi ayrıca doğrulanır.
        return match (true) {
            str_starts_with($uri, 'mailto:') => filter_var(substr($uri, 7), FILTER_VALIDATE_EMAIL) !== false,
            str_starts_with($uri, 'tel:') => preg_match(self::PHONE_PATTERN, substr($uri, 4)) === 1,
            default => filter_var($uri, FILTER_VALIDATE_URL) !== false && parse_url($uri, PHP_URL_HOST) !== null,
        };
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::isValid($value)) {
            $fail(__('seo.validation.security.contact_invalid'));
        }
    }
}
