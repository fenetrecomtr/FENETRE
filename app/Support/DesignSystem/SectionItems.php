<?php

namespace App\Support\DesignSystem;

/**
 * Section'ların liste verisi için tek politika: zorunlu alanı eksik ya da boş öğe sessizce atılır.
 *
 * Panelden ya da içerik kaynağından eksik bir alan geldiğinde bileşenler "Undefined array key" ile sayfayı düşürmez;
 * eksik öğe basılmaz, hiç öğe kalmazsa section kendisini hiç basmaz (boş kabuk bırakılmaz).
 */
final class SectionItems
{
    /**
     * Zorunlu anahtarların hepsi dolu olan öğeleri sıralı liste olarak döndürür.
     *
     * @param  iterable<mixed>|null  $items  Ham öğe listesi
     * @param  list<string>  $required  Dolu olması gereken anahtarlar
     * @return list<array<string, mixed>>
     */
    public static function keep(?iterable $items, array $required = []): array
    {
        $kept = [];

        foreach ($items ?? [] as $item) {
            if (! is_array($item)) {
                continue;
            }

            foreach ($required as $key) {
                if (! filled($item[$key] ?? null)) {
                    continue 2;
                }
            }

            $kept[] = $item;
        }

        return $kept;
    }
}
