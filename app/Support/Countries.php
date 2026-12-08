<?php

namespace App\Support;

use Locale;
use ResourceBundle;

/** ISO 3166-1 ülke listesi; adlar verilen dilde ICU verisinden gelir. */
final class Countries
{
    /**
     * Ülke kodu => ad, adına göre sıralı.
     *
     * @return array<string, string>
     */
    public static function options(string $locale): array
    {
        $codes = array_filter(
            array_keys(iterator_to_array(ResourceBundle::create('en', 'ICUDATA-region')['Countries'])),
            fn (string $code): bool => (bool) preg_match('/^[A-Z]{2}$/', $code) && ! in_array($code, ['ZZ', 'XA', 'XB', 'QO', 'EU', 'UN', 'EZ', 'XK'], true),
        );

        $options = [];
        foreach ($codes as $code) {
            $name = Locale::getDisplayRegion('-'.$code, $locale);

            if ($name !== $code && $name !== '') {
                $options[$code] = $name;
            }
        }

        asort($options, SORT_LOCALE_STRING);

        return $options;
    }
}
