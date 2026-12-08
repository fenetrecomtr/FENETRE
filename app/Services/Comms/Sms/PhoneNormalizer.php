<?php

namespace App\Services\Comms\Sms;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

/**
 * Telefon numarasını doğrulayıp E.164 (`+` ve ülke kodlu rakamlar) biçimine çevirir. Ülke kodu olmayan ulusal numaralar
 * `comms.sms.default_country_prefix` ülkesine göre yorumlanır. Geçersiz numara için null döner (gönderim yapılmaz).
 */
class PhoneNormalizer
{
    public function __construct(private readonly PhoneNumberUtil $util) {}

    public static function make(): self
    {
        return new self(PhoneNumberUtil::getInstance());
    }

    public function toE164(string $phone): ?string
    {
        $phone = trim($phone);

        if ($phone === '') {
            return null;
        }

        if (str_starts_with($phone, '00')) {
            $phone = '+'.substr($phone, 2);
        }

        try {
            $number = $this->util->parse($phone, $this->defaultRegion());
        } catch (NumberParseException) {
            return null;
        }

        return $this->util->isValidNumber($number) ? $this->util->format($number, PhoneNumberFormat::E164) : null;
    }

    /** Ülke kodundan (örn. `+90`) bölge kodunu (`TR`) çıkarır; tanınmazsa null (ulusal numara reddedilir). */
    private function defaultRegion(): ?string
    {
        $code = (int) preg_replace('/\D/', '', (string) config('comms.sms.default_country_prefix'));
        $region = $this->util->getRegionCodeForCountryCode($code);

        return $region === 'ZZ' ? null : $region;
    }

    /** E.164 numaranın ülke çağrı kodu (örn. `+905...` -> 90); çözülemezse null. */
    public function countryCode(string $e164): ?int
    {
        try {
            return $this->util->parse($e164)->getCountryCode();
        } catch (NumberParseException) {
            return null;
        }
    }
}
