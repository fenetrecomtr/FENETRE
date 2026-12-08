<?php

namespace App\Support\Search;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Filament genel aramasında çok dilli (JSON) alanları doğru aratır.
 *
 * Varsayılan arama JSON sütununu düz metin gibi tarar; bu yüzden "tr" gibi bir
 * dil kodu aratıldığında anahtar adları eşleşir ve her kayıt gelir. Burada her
 * desteklenen dil için yalnızca o dilin DEĞERİ (`name->tr`) küçük harfle karşılaştırılır.
 *
 * Kullanım: kaynak sınıfta `use SearchesTranslatedAttributes;` ve
 * `getGloballySearchableAttributes()` içinde çok dilli alan adını yazmak yeterlidir.
 */
trait SearchesTranslatedAttributes
{
    /**
     * @param  Builder<Model>  $query
     * @param  array<string>  $searchAttributes
     * @return Builder<Model>
     */
    protected static function applyGlobalSearchAttributeConstraint(Builder $query, string $search, array $searchAttributes, bool &$isFirst): Builder
    {
        $model = new (static::getModel());
        $translatable = method_exists($model, 'getTranslatableAttributes') ? $model->getTranslatableAttributes() : [];
        $plain = array_values(array_diff($searchAttributes, $translatable));

        if ($plain !== []) {
            parent::applyGlobalSearchAttributeConstraint($query, $search, $plain, $isFirst);
        }

        $pattern = '%'.addcslashes(mb_strtolower($search), '%_\\').'%';

        foreach (array_intersect($searchAttributes, $translatable) as $attribute) {
            foreach (array_keys(config('locales.supported')) as $locale) {
                $column = $query->getGrammar()->wrap($query->qualifyColumn($attribute).'->'.$locale);

                $query->{$isFirst ? 'whereRaw' : 'orWhereRaw'}("LOWER({$column}) LIKE ?", [$pattern]);

                $isFirst = false;
            }
        }

        return $query;
    }
}
