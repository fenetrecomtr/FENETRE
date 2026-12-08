<?php

namespace App\Support\DesignSystem;

use Illuminate\Support\Str;

/**
 * Section'ların başlık/alan kimliklerinin tek üreticisi (tüm `x-ui.section.*` bileşenleri bunu kullanır).
 *
 * Kimlik, açıkça verilen önekten ya da bölüm başlığından türetilir (`sec-` + başlığın kısa adresi); böylece çıktı aynı girdi
 * için hep aynı kalır (sayfa önbelleği ve ETag kararlıdır) ve derin bağlantı (`#sec-fiyatlar`) okunur. Başlıktan okunur adres
 * çıkmazsa (yalnız simge ya da boş) kısa özet kullanılır. Aynı sayfada aynı önek ikinci kez istenirse sıra eki alır (`-2`, `-3`),
 * bu yüzden `aria-labelledby` ve `<label for>` bağlantıları hiçbir zaman çakışmaz. Sayaç isteğe bağlıdır: istek bitince kaybolur.
 */
final class SectionIds
{
    /** Sayacın tutulduğu istek niteliği. */
    private const ATTRIBUTE = 'design_system.section_ids';

    /** Başlıktan türetilen kimliklerin öneki. */
    private const PREFIX = 'sec-';

    /** Başlıktan türetilen adres parçasının en çok uzunluğu. */
    private const SLUG_LENGTH = 48;

    /**
     * Sayfada benzersiz kimlik öneki döndürür.
     *
     * @param  string  $seed  Önek verilmediğinde kimliğin türetileceği metin (genellikle bölüm başlığı)
     * @param  string|null  $explicit  Çağıranın verdiği önek; doluysa olduğu gibi kullanılır
     */
    public static function make(string $seed, ?string $explicit = null): string
    {
        $base = filled($explicit) ? $explicit : self::PREFIX.self::slug($seed);

        $attributes = request()->attributes;
        $counts = $attributes->get(self::ATTRIBUTE, []);
        $counts[$base] = ($counts[$base] ?? 0) + 1;
        $attributes->set(self::ATTRIBUTE, $counts);

        return $counts[$base] === 1 ? $base : $base.'-'.$counts[$base];
    }

    /** Başlıktan okunur, kısa ve ASCII bir adres parçası üretir; üretilemezse başlığın kısa özeti döner. */
    private static function slug(string $seed): string
    {
        $slug = trim(substr(Str::slug($seed), 0, self::SLUG_LENGTH), '-');

        return $slug !== '' ? $slug : substr(md5($seed), 0, 8);
    }
}
