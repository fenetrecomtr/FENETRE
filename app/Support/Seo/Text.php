<?php

namespace App\Support\Seo;

/** Metin dosyası üreticilerinin ortak temizleyicisi: yönetici girdisi yeni satır veya yönerge enjekte edemez. */
final class Text
{
    /**
     * Değeri tek satıra indirir: CR/LF, NUL ve diğer denetim karakterleri (Unicode satır ayırıcıları dahil)
     * boşluğa çevrilir, ardışık boşluklar tek boşluğa düşer, uçlar kırpılır.
     */
    public static function singleLine(?string $value): string
    {
        $clean = preg_replace('/[\x00-\x1F\x7F\x{0085}\x{2028}\x{2029}]/u', ' ', (string) $value) ?? '';

        return trim((string) preg_replace('/\s+/u', ' ', $clean));
    }
}
