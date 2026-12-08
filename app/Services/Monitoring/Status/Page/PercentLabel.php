<?php

namespace App\Services\Monitoring\Status\Page;

/**
 * Ondalık metni dilin yüzde yazımına çevirir (yalnız metin işlemi; kayan nokta hesabı yoktur): tr `%99,50`, en `99.50%`,
 * de/fr `99,50 %` (bölünmez boşluk), nl `99,50%`.
 */
final class PercentLabel
{
    /** Dil => [ondalık ayırıcı, kalıp]. Tanımsız dil İngilizce yazımı kullanır. */
    private const FORMATS = [
        'tr' => [',', '%%%s'],
        'en' => ['.', '%s%%'],
        'de' => [',', "%s\u{00A0}%%"],
        'fr' => [',', "%s\u{00A0}%%"],
        'nl' => [',', '%s%%'],
    ];

    public static function format(string $decimal, string $locale): string
    {
        [$separator, $pattern] = self::FORMATS[$locale] ?? self::FORMATS['en'];

        return sprintf($pattern, str_replace('.', $separator, $decimal));
    }
}
