<?php

namespace App\Filament\Forms\Cms;

use App\Models\Cms\SeoMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * SEO formunun (`SeoSection`) durumunu `seo_meta` satırlarıyla eşler: dil başına bir satır okunur/yazılır.
 * Hiçbir alanı doldurulmamış (hepsi varsayılan) bir dil için satır oluşturulmaz; böylece tablo gereksiz satırla şişmez.
 */
final class SeoState
{
    /** Formda düzenlenen sütunlar. */
    public const FIELDS = [
        'title', 'description', 'canonical_url', 'focus_keyword', 'secondary_keywords',
        'robots_index', 'robots_follow', 'robots_extra',
        'og_title', 'og_description', 'og_type', 'og_image_media_id', 'og_image_alt',
        'twitter_card', 'twitter_title', 'twitter_description',
        'breadcrumb_title', 'sitemap_include', 'sitemap_priority', 'sitemap_changefreq',
        'schema_type', 'schema_custom_jsonld', 'hreflang_exclude',
    ];

    /**
     * Bir dilin boş SEO satırı: sütun varsayılanlarıyla aynıdır.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'title' => null, 'description' => null, 'canonical_url' => null, 'focus_keyword' => null,
            'secondary_keywords' => [], 'robots_index' => true, 'robots_follow' => true, 'robots_extra' => [],
            'og_title' => null, 'og_description' => null, 'og_type' => 'website', 'og_image_media_id' => null,
            'og_image_alt' => null, 'twitter_card' => 'summary_large_image', 'twitter_title' => null,
            'twitter_description' => null, 'breadcrumb_title' => null, 'sitemap_include' => true,
            'sitemap_priority' => null, 'sitemap_changefreq' => null, 'schema_type' => null,
            'schema_custom_jsonld' => null, 'hreflang_exclude' => false,
        ];
    }

    /**
     * Form durumu: her desteklenen dil için satır (yoksa varsayılanlar).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function fill(Model $record): array
    {
        $rows = $record->getRelationValue('seo')->keyBy('locale');
        $state = [];

        foreach (array_keys(config('locales.supported')) as $locale) {
            /** @var SeoMeta|null $row */
            $row = $rows->get($locale);
            $state[$locale] = $row === null
                ? self::defaults()
                : [...self::defaults(), ...array_filter(Arr::only($row->attributesToArray(), self::FIELDS), fn (mixed $value): bool => $value !== null)];

            if ($row?->sitemap_priority !== null) {
                $state[$locale]['sitemap_priority'] = number_format((float) $row->sitemap_priority, 1, '.', '');
            }
        }

        return $state;
    }

    /**
     * Form durumunu kaydeder.
     *
     * @param  array<string, array<string, mixed>>  $state  Dil => alanlar.
     */
    public static function persist(Model $record, array $state): void
    {
        foreach (array_keys(config('locales.supported')) as $locale) {
            $values = self::normalize($state[$locale] ?? []);
            $seo = $record->morphMany(SeoMeta::class, 'seoable');
            $existing = (clone $seo)->where('locale', $locale)->first();

            if ($existing === null && $values === self::normalize([])) {
                continue;
            }

            $seo->updateOrCreate(['locale' => $locale], $values);
        }
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private static function normalize(array $input): array
    {
        $values = [...self::defaults(), ...Arr::only($input, self::FIELDS)];

        foreach ($values as $field => $value) {
            if (is_string($value)) {
                $value = trim($value);
                $values[$field] = $value === '' ? null : $value;
            }
        }

        foreach (self::defaults() as $field => $default) {
            if ($values[$field] === null && $default !== null) {
                $values[$field] = $default;
            }
        }

        foreach (['secondary_keywords', 'robots_extra'] as $list) {
            $values[$list] = array_values(array_filter((array) $values[$list], fn (mixed $item): bool => filled($item)));
        }

        foreach (['robots_index', 'robots_follow', 'sitemap_include', 'hreflang_exclude'] as $flag) {
            $values[$flag] = (bool) $values[$flag];
        }

        $values['og_image_media_id'] = filled($values['og_image_media_id']) ? (int) $values['og_image_media_id'] : null;
        $values['sitemap_priority'] = filled($values['sitemap_priority']) ? (string) $values['sitemap_priority'] : null;

        return $values;
    }
}
