<?php

namespace App\Site\Search;

use App\Site\Search\Data\SearchHit;
use App\Site\Search\Data\SearchResults;
use App\Site\Search\Engines\SearchEngine;
use App\Site\Settings\SiteSettings;

/**
 * Genel site araması giriş noktası: sorguyu temizler, sözcüklere ve eş anlamlılara ayırır, motora sorar,
 * sonuçları türe göre gruplar ve sayfalar. Sonuç sayfası ve öneri uç noktası aynı servisi kullanır.
 */
final class SiteSearch
{
    /** Sorgunun en çok uzunluğu (karakter). */
    public const MAX_QUERY_LENGTH = 100;

    /** Motordan istenen en çok sonuç (tüm türler birlikte). */
    private const ENGINE_LIMIT = 100;

    /** Tür seçilmemişken her grupta gösterilen sonuç sayısı. */
    private const GROUP_PREVIEW = 5;

    /** Öneri uç noktasının en çok öğesi. */
    public const SUGGESTION_LIMIT = 6;

    /** Dizinlenen belge türleri, sonuç sayfasındaki grup sırasıyla. */
    public const TYPES = ['page', 'post', 'catalog', 'faq'];

    public function __construct(
        private readonly SearchEngine $engine,
        private readonly QueryNormalizer $normalizer,
        private readonly SiteSettings $settings,
        private readonly SearchQueryLog $log,
    ) {}

    /** Etiket ve gizli karakterlerden arındırılmış, kısaltılmış sorgu. */
    public function sanitize(string $query): string
    {
        $clean = trim((string) preg_replace('/\s+/u', ' ', strip_tags($query)));

        return mb_substr((string) preg_replace('/[\p{C}]+/u', '', $clean), 0, self::MAX_QUERY_LENGTH);
    }

    /** Sonuç sayfası araması: türe göre gruplu; `$type` verilirse yalnız o tür sayfalanır. Sorgu günlüğe sayılır. */
    public function search(string $query, string $locale, ?string $type = null, int $page = 1): SearchResults
    {
        $query = $this->sanitize($query);
        $type = in_array($type, self::TYPES, true) ? $type : null;
        $groups = $this->groups($query, $locale);

        if ($groups === [] || $this->tooShort($query)) {
            return new SearchResults($query, [], [], [], tooShort: $query !== '');
        }

        $hits = $this->engine->search($locale, $groups, null, self::ENGINE_LIMIT);
        $byType = [];

        foreach (self::TYPES as $docType) {
            $matching = array_values(array_filter($hits, fn (SearchHit $hit): bool => $hit->docType === $docType));

            if ($matching !== []) {
                $byType[$docType] = $matching;
            }
        }

        $totals = array_map('count', $byType);

        // Yalnız tür seçilmemiş ilk sayfa isteği sayılır; tür süzgecine tıklamak aynı sorguyu yeniden saymaz.
        if ($page === 1 && $type === null) {
            $this->log->record($locale, $query, array_sum($totals));
        }

        $tokens = array_column($groups, 0);

        if ($type === null || ! isset($byType[$type])) {
            return new SearchResults($query, array_map(fn (array $list): array => array_slice($list, 0, self::GROUP_PREVIEW), $byType), $totals, $tokens);
        }

        $perPage = max(1, (int) config('site.search.limit_per_type'));
        $lastPage = max(1, (int) ceil(count($byType[$type]) / $perPage));
        $page = min(max(1, $page), $lastPage);

        return new SearchResults($query, [$type => array_slice($byType[$type], ($page - 1) * $perPage, $perPage)], $totals, $tokens, $page, $lastPage);
    }

    /**
     * Anlık öneri: en alakalı birkaç sonuç. Sorgu günlüğüne yazılmaz (her tuş vuruşu bir arama sayılmaz).
     *
     * @return array{tokens: list<string>, hits: list<SearchHit>}
     */
    public function suggest(string $query, string $locale): array
    {
        $query = $this->sanitize($query);
        $groups = $this->groups($query, $locale);

        if ($groups === [] || $this->tooShort($query)) {
            return ['tokens' => [], 'hits' => []];
        }

        return [
            'tokens' => array_column($groups, 0),
            'hits' => $this->engine->search($locale, $groups, null, self::SUGGESTION_LIMIT),
        ];
    }

    /** Sorgu en az `min_chars` karakter içermiyor mu? */
    public function tooShort(string $query): bool
    {
        return mb_strlen($query) < (int) config('site.search.min_chars');
    }

    /**
     * Sorgu sözcükleri; her biri yöneticinin tanımladığı eş anlamlılarla genişletilir. İlk öğe sözcüğün kendisidir.
     *
     * @return list<list<string>>
     */
    private function groups(string $query, string $locale): array
    {
        $synonyms = $this->synonymIndex($locale);

        return array_map(function (string $token) use ($synonyms, $locale): array {
            $alternatives = [$token];

            foreach ($synonyms[$this->normalizer->fold($token)] ?? [] as $related) {
                $alternatives[] = $this->normalizer->stem($related, $locale);
            }

            return array_values(array_unique($alternatives));
        }, $this->normalizer->tokens($query, $locale));
    }

    /**
     * Dilin eş anlamlı haritası: katlanmış sözcük -> aynı gruptaki diğer katlanmış sözcükler.
     *
     * @return array<string, list<string>>
     */
    private function synonymIndex(string $locale): array
    {
        $map = [];

        foreach ($this->settings->search_synonyms[$locale] ?? [] as $group) {
            $words = array_values(array_unique(array_filter(array_map($this->normalizer->fold(...), $group))));

            foreach ($words as $word) {
                $related = array_values(array_unique([...($map[$word] ?? []), ...array_diff($words, [$word])]));
                $map[$word] = $related;
                $map[$this->normalizer->stem($word, $locale)] = $related;
            }
        }

        return $map;
    }
}
