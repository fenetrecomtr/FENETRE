<?php

namespace App\Support;

use Locale;
use ResourceBundle;

/** ISO 3166-1 ülke listesi; adlar verilen dilde ICU verisinden gelir. */
final class Countries
{
    /** ICU'nun bölge listesinde bulunan ama ülke sayılmayan kodlar. */
    private const NOT_COUNTRIES = ['ZZ', 'XA', 'XB', 'QO', 'EU', 'UN', 'EZ', 'XK'];

    /** Tek ülke kodunun verilen dildeki adı; çözülemezse kodun kendisi döner. */
    public static function name(string $code, string $locale): string
    {
        $code = strtoupper($code);

        if (preg_match('/^[A-Z]{2}$/', $code) !== 1 || in_array($code, self::NOT_COUNTRIES, true)) {
            return $code;
        }

        $name = Locale::getDisplayRegion('-'.$code, $locale);

        return $name !== false && $name !== '' ? $name : $code;
    }

    /**
     * Ülke kodu => ad, adına göre sıralı.
     *
     * @return array<string, string>
     */
    public static function options(string $locale): array
    {
        $codes = array_filter(
            array_keys(iterator_to_array(ResourceBundle::create('en', 'ICUDATA-region')['Countries'])),
            fn (string $code): bool => (bool) preg_match('/^[A-Z]{2}$/', $code) && ! in_array($code, self::NOT_COUNTRIES, true),
        );

        $options = [];
        foreach ($codes as $code) {
            $name = Locale::getDisplayRegion('-'.$code, $locale);

            if ($name !== false && $name !== $code && $name !== '') {
                $options[$code] = $name;
            }
        }

        asort($options, SORT_LOCALE_STRING);

        return $options;
    }
}
