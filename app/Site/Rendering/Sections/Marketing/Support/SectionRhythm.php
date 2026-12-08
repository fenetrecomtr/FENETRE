<?php

namespace App\Site\Rendering\Sections\Marketing\Support;

use App\Site\Rendering\SiteContext;
use WeakMap;

/**
 * Aynı sayfada aynı türden blokların kaçıncı olduğunu sayar. Art arda gelen iki bloğun aynı kompozisyonla
 * çıkmaması için eşleyiciler sıra numarasının çift/tek oluşuna göre yerleşimi değiştirir.
 *
 * Sayaç sayfa bağlamına (`SiteContext` nesnesi) bağlıdır; bağlam bırakılınca kayıt kendiliğinden düşer, bu yüzden
 * istekler, komut satırı çalıştırmaları ve testler birbirinin sırasını etkilemez.
 */
final class SectionRhythm
{
    /** @var WeakMap<SiteContext, array<string, int>>|null */
    private static ?WeakMap $counts = null;

    /**
     * Bağlamdaki bu türün sıradaki sıra numarasını (0'dan başlar) verir ve sayacı ilerletir.
     *
     * @param  string  $key  Sayacı ayıran anahtar (blok anahtarı).
     */
    public static function next(SiteContext $context, string $key): int
    {
        self::$counts ??= new WeakMap;

        $counts = self::$counts[$context] ?? [];
        $index = $counts[$key] ?? 0;
        $counts[$key] = $index + 1;
        self::$counts[$context] = $counts;

        return $index;
    }
}
