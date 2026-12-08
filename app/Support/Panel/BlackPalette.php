<?php

namespace App\Support\Panel;

/**
 * Panelin birincil rengi: siyah. Zemin açık kalır (gri tonlar Neutral paletinden gelir).
 * Düğme ve seçili öğe rengi 600 tonundan okunur; bu ton siyahtır.
 */
final class BlackPalette
{
    /** @return array<int, string> */
    public static function shades(): array
    {
        return [
            50 => '#fafafa',
            100 => '#f5f5f5',
            200 => '#e5e5e5',
            300 => '#d4d4d4',
            400 => '#a3a3a3',
            500 => '#404040',
            600 => '#0a0a0a',
            700 => '#000000',
            800 => '#000000',
            900 => '#000000',
            950 => '#000000',
        ];
    }
}
