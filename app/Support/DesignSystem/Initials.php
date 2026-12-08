<?php

namespace App\Support\DesignSystem;

/**
 * Baş harf damgalarının tek büyük harf çevirisi: Türkçe arayüzde i/ı harfleri İ/I olur
 * (`mb_strtoupper` "i" harfini "I" yapar).
 */
final class Initials
{
    /** Metni etkin dile göre büyük harfe çevirir. */
    public static function upper(string $text): string
    {
        $text = app()->getLocale() === 'tr' ? strtr($text, ['i' => 'İ', 'ı' => 'I']) : $text;

        return mb_strtoupper($text, 'UTF-8');
    }
}
