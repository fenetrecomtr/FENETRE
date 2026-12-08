<?php

namespace App\Filament\Forms\Cms;

use App\Models\Cms\FaqGroup;
use App\Models\Cms\PostCategory;
use App\Models\Cms\Screenshot;
use App\Models\Cms\Tag;
use App\Models\Module;
use App\Models\Plan;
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

    /**
     * @param  string  $exists  Laravel `exists` kuralı gövdesi (`tablo,kolon`).
     * @return array<int, string>
     */
    public static function for(string $exists): array
    {
        $table = explode(',', $exists)[0];
        $model = self::MODELS[$table] ?? null;

        if ($model === null) {
            return [];
        }

        return (new $model)->newQuery()->limit(200)->get()
            ->mapWithKeys(fn (Model $record): array => [(int) $record->getKey() => self::label($record)])
            ->all();
    }

    private static function label(Model $record): string
    {
        foreach (['name', 'caption', 'key', 'code'] as $attribute) {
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
