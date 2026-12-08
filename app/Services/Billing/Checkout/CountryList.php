<?php

namespace App\Services\Billing\Checkout;

use ResourceBundle;

/** ISO 3166-1 alpha-2 ülke listesi (ICU verisinden; dile göre yerelleştirilmiş adlarla). */
final class CountryList
{
    /** ICU'nun ülke olmayan özel/karma bölge kodları. */
    private const EXCLUDED = ['AC', 'CP', 'DG', 'EA', 'EU', 'EZ', 'IC', 'QO', 'TA', 'UN', 'XA', 'XB', 'ZZ'];

    /**
     * @return array<string, string> kod => ad (ada göre sıralı)
     */
    public function names(string $locale): array
    {
        $countries = ResourceBundle::create($locale, 'ICUDATA-region')['Countries'] ?? [];
        $names = [];

        foreach ($countries as $code => $name) {
            if (preg_match('/^[A-Z]{2}$/', (string) $code) === 1 && ! in_array($code, self::EXCLUDED, true)) {
                $names[(string) $code] = (string) $name;
            }
        }

        asort($names, SORT_LOCALE_STRING);

        return $names;
    }

    public function has(string $code): bool
    {
        return array_key_exists(strtoupper($code), $this->names('en'));
    }
}
