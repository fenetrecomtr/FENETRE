<?php

namespace App\Support\Search;

use App\Support\Database\WrappedSql;
use App\Support\Lang\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Çok dilli (JSON) bir sütunda, desteklenen her dilin DEĞERİ üzerinden büyük/küçük harfe duyarsız arama yapar.
 *
 * Düz `LIKE` JSON metnini taradığı için dil kodu (`tr`, `en`) aratıldığında anahtar adları eşleşir; burada yalnız
 * `name->tr` gibi dil değerleri karşılaştırılır. Genel arama (`SearchesTranslatedAttributes`) ve tablo
 * arama kutuları aynı mantığı kullanır.
 */
final class TranslatedColumnSearch
{
    /**
     * Sorguya "dillerden herhangi birinde içerir" koşulunu ekler. `$or` doğruysa mevcut koşullara OR ile bağlanır.
     *
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    public static function apply(Builder $query, string $attribute, string $search, bool $or = false): Builder
    {
        // Küçültme iki tarafta da veritabanında yapılır: PHP'nin mb_strtolower'ı "İ" harfini iki karaktere böler, MySQL LOWER() ise bölmez.
        $pattern = '%'.addcslashes($search, '%_\\').'%';

        foreach (Locales::codes() as $locale) {
            $condition = new WrappedSql('LOWER(%s) LIKE LOWER(?)', [$query->qualifyColumn($attribute).'->'.$locale]);

            $query->whereRaw($condition, [$pattern], $or ? 'or' : 'and');

            $or = true;
        }

        return $query;
    }
}
