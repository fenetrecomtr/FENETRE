<?php

namespace App\Services\Search;

use Normalizer;

/**
 * Arama metnini Türkçe duyarlı biçimde katlar. Dizinleme ve sorgu AYNI sınıfı kullanır; böylece "IŞIK", "ışık",
 * "isik" ve "İstanbul"/"istanbul" birbirini bulur.
 */
final class SearchTextFolder
{
    /** Yerel harf eşlemesi: büyük/küçük `i` ailesi önce Türkçe kurala göre, sonra ASCII'ye indirgenir. */
    private const LETTERS = [
        'İ' => 'i', 'I' => 'ı',
        'ı' => 'i', 'ş' => 's', 'ğ' => 'g', 'ü' => 'u', 'ö' => 'o', 'ç' => 'c',
        'ß' => 'ss', 'æ' => 'ae', 'œ' => 'oe', 'ø' => 'o', 'đ' => 'd', 'ł' => 'l',
    ];

    /** Metni küçük harfli, aksansız, tek boşluklu hale getirir. */
    public static function fold(string $text): string
    {
        $text = mb_strtolower(strtr($text, ['İ' => 'i', 'I' => 'ı']), 'UTF-8');
        $text = strtr($text, self::LETTERS);

        $decomposed = Normalizer::normalize($text, Normalizer::FORM_D);
        $text = preg_replace('/\p{Mn}+/u', '', is_string($decomposed) ? $decomposed : $text) ?? $text;

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    /** Telefon benzeri sorgular için yalnız rakamlar (E.164 ve yerel yazımlar aynı biçime iner). */
    public static function digits(string $text): string
    {
        return (string) preg_replace('/\D+/', '', $text);
    }
}
