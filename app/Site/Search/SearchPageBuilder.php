<?php

namespace App\Site\Search;

use App\Site\Routing\SiteUrlGenerator;
use App\Site\Search\Data\PresentedHit;
use App\Site\Search\Data\SearchResults;

/**
 * Arama sonuç sayfasının görünüm verisini kurar: sorgudan duruma (boş, çok kısa, sonuçsuz, sonuçlu), tür süzgeçlerine,
 * gruplu sonuçlara ve sayfalamaya kadar. HTML üretmez; `site.search.results` görünümü bu diziyi basar.
 * Tüm metinler dil dosyasından ve motor sonuçlarından gelir, sabit metin yoktur.
 */
final class SearchPageBuilder
{
    /** Sonuç satırındaki özetin en çok uzunluğu (karakter). */
    private const EXCERPT_LENGTH = 220;

    /** Sayfalama bağlantılarındaki sayfa numarası yer tutucusu (`x-ui.pagination` sözleşmesi). */
    private const PAGE_PLACEHOLDER = ':page';

    public function __construct(
        private readonly SiteSearch $search,
        private readonly SearchHitPresenter $presenter,
        private readonly SiteUrlGenerator $urls,
    ) {}

    /**
     * İstek sorgusundaki `q` değeri: dizi ya da başka tür gelirse boş, aksi halde temizlenmiş sorgu.
     *
     * @param  array<string, mixed>  $requestQuery
     */
    public function queryFrom(array $requestQuery): string
    {
        return is_string($requestQuery['q'] ?? null) ? $this->search->sanitize($requestQuery['q']) : '';
    }

    /**
     * @param  array<string, mixed>  $requestQuery  İstek sorgu parametreleri (`q`, `type`, `page`).
     * @return array{
     *     state: string, query: string, type: ?string, action: string, minChars: int, status: string,
     *     filters: list<array{label: string, count: int, href: string, current: bool}>,
     *     groups: list<array{type: string, label: string, total: int, hits: list<PresentedHit>, moreHref: ?string}>,
     *     pagination: ?array{current: int, last: int, href: string}
     * }
     */
    public function build(string $locale, array $requestQuery, int $page): array
    {
        $query = $this->queryFrom($requestQuery);
        $requestedType = is_string($requestQuery['type'] ?? null) ? $requestQuery['type'] : null;
        $view = [
            'state' => 'idle',
            'query' => $query,
            'type' => null,
            'action' => $this->urls->route('site.search', $locale),
            'minChars' => (int) config('site.search.min_chars'),
            'status' => '',
            'filters' => [],
            'groups' => [],
            'pagination' => null,
        ];

        if ($query === '') {
            return $view;
        }

        $results = $this->search->search($query, $locale, $requestedType, $page);

        if ($results->tooShort) {
            return [...$view, 'state' => 'too_short'];
        }

        if ($results->isEmpty()) {
            return [...$view, 'state' => 'empty', 'status' => trans_choice('site_search.status', 0, [], $locale)];
        }

        // Tür süzgeci yalnız sonucu olan bir türse geçerlidir; aksi halde tüm türler gösterilir.
        $type = $requestedType !== null && isset($results->totals[$requestedType]) ? $requestedType : null;

        return [
            ...$view,
            'state' => 'results',
            'type' => $type,
            'status' => trans_choice('site_search.status', $results->total(), [], $locale),
            'filters' => $this->filters($results, $locale, $type),
            'groups' => $this->groups($results, $locale, $type),
            'pagination' => $type === null || $results->lastPage < 2 ? null : [
                'current' => $results->page,
                'last' => $results->lastPage,
                'href' => $this->urls->route('site.search', $locale, ['q' => $query, 'type' => $type]).'&page='.self::PAGE_PLACEHOLDER,
            ],
        ];
    }

    /**
     * Süzgeç bağlantıları: "Tümü" + sonucu olan her tür (sayısıyla).
     *
     * @return list<array{label: string, count: int, href: string, current: bool}>
     */
    private function filters(SearchResults $results, string $locale, ?string $type): array
    {
        $filters = [[
            'label' => __('site_search.filters.all', [], $locale),
            'count' => $results->total(),
            'href' => $this->urls->route('site.search', $locale, ['q' => $results->query]),
            'current' => $type === null,
        ]];

        foreach ($results->totals as $docType => $count) {
            $filters[] = [
                'label' => __('site_search.types.'.$docType, [], $locale),
                'count' => $count,
                'href' => $this->urls->route('site.search', $locale, ['q' => $results->query, 'type' => $docType]),
                'current' => $type === $docType,
            ];
        }

        return $filters;
    }

    /**
     * Türe göre sonuç grupları; tür seçilmemişse her grup, tamamını gösteren bağlantı taşır.
     *
     * @return list<array{type: string, label: string, total: int, hits: list<PresentedHit>, moreHref: ?string}>
     */
    private function groups(SearchResults $results, string $locale, ?string $type): array
    {
        $groups = [];

        foreach ($results->groups as $docType => $hits) {
            $total = $results->totals[$docType];

            $groups[] = [
                'type' => $docType,
                'label' => __('site_search.types.'.$docType, [], $locale),
                'total' => $total,
                'hits' => array_map(fn ($hit): PresentedHit => $this->presenter->present($hit, $results->tokens, $locale, self::EXCERPT_LENGTH), $hits),
                'moreHref' => $type === null && $total > count($hits)
                    ? $this->urls->route('site.search', $locale, ['q' => $results->query, 'type' => $docType])
                    : null,
            ];
        }

        return $groups;
    }
}
