<?php

namespace App\Filament\Forms\Cms;

use App\Models\Cms\FaqGroup;
use App\Models\Cms\PostCategory;
use App\Models\Cms\Screenshot;
use App\Models\Cms\Tag;
use App\Models\Module;
use App\Models\Plan;
use App\Support\Lang\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Blok alanlarındaki kayıt başvurularının (`exists` kuralındaki tablo) seçici seçeneklerini üretir.
 * Tablo adından modele ve görünen ada eşler; her seçenek `kimlik => ad` biçimindedir.
 */
final class ReferenceOptions
{
    /** Tablo => model sınıfı. */
    private const MODELS = [
        'cms_faq_groups' => FaqGroup::class,
        'cms_post_categories' => PostCategory::class,
        'cms_tags' => Tag::class,
        'cms_screenshots' => Screenshot::class,
        'plans' => Plan::class,
        'modules' => Module::class,
    ];

    /** Etiket ve arama için sırayla bakılan alanlar. */
    private const LABEL_ATTRIBUTES = ['name', 'caption', 'key', 'code'];

    /** Açılışta ve aramada listelenen en çok kayıt; geri kalanına arama ile ulaşılır. */
    private const LIMIT = 50;

    /**
     * Açılış listesi: kararlı sırayla ilk kayıtlar (sınırlı liste her açılışta aynı kayıtları gösterir).
     *
     * @param  string  $exists  Laravel `exists` kuralı gövdesi (`tablo,kolon`).
     * @return array<int, string>
     */
    public static function for(string $exists): array
    {
        return self::search($exists, '');
    }

    /**
     * Sunucu tarafı arama: ad (çok dilli adlarda her dilin değeri), anahtar ve kod alanlarında geçen metni arar.
     *
     * @return array<int, string>
     */
    public static function search(string $exists, string $term): array
    {
        $model = self::modelFor($exists);

        if ($model === null) {
            return [];
        }

        $query = (new $model)->newQuery()->orderBy((new $model)->getKeyName())->limit(self::LIMIT);

        if (trim($term) !== '') {
            $like = '%'.addcslashes(trim($term), '\\%_').'%';
            $query->where(fn (Builder $match) => self::applySearch($match, new $model, $like));
        }

        return self::options($query->get());
    }

    /**
     * Seçili kimliklerin etiketleri; listenin dışında kalan (arama ile seçilmiş) kayıtlar da çözülür.
     *
     * @param  array<int, int|string>  $ids
     * @return array<int, string>
     */
    public static function labels(string $exists, array $ids): array
    {
        $model = self::modelFor($exists);

        if ($model === null || $ids === []) {
            return [];
        }

        return self::options((new $model)->newQuery()->whereKey($ids)->get());
    }

    /** @return class-string<Model>|null */
    private static function modelFor(string $exists): ?string
    {
        return self::MODELS[explode(',', $exists)[0]] ?? null;
    }

    /**
     * Ad/başlık, anahtar ve kod alanlarında `LIKE` araması ekler; çok dilli alanlarda her dilin değerine bakılır.
     *
     * @param  Builder<Model>  $query
     */
    private static function applySearch(Builder $query, Model $model, string $like): void
    {
        foreach (self::LABEL_ATTRIBUTES as $attribute) {
            if (! in_array($attribute, $model->getFillable(), true)) {
                continue;
            }

            if (in_array($attribute, $model->translatable ?? [], true)) {
                // JSON değeri ikili sıralamayla (büyük/küçük harf duyarlı) okunur; iki taraf da küçültülerek karşılaştırılır.
                foreach (Locales::codes() as $locale) {
                    $query->orWhereRaw('lower('.$query->getGrammar()->wrap("{$attribute}->{$locale}").') like ?', [mb_strtolower($like)]);
                }

                continue;
            }

            $query->orWhere($attribute, 'like', $like);
        }
    }

    /**
     * @param  Collection<int, Model>  $records
     * @return array<int, string>
     */
    private static function options(Collection $records): array
    {
        return $records->mapWithKeys(fn (Model $record): array => [(int) $record->getKey() => self::label($record)])->all();
    }

    private static function label(Model $record): string
    {
        foreach (self::LABEL_ATTRIBUTES as $attribute) {
            $value = $record->getAttribute($attribute);

            if (is_array($value)) {
                $value = $value[config('locales.default')] ?? reset($value);
            }

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return '#'.$record->getKey();
    }
}
