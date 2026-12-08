<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Site\Search\SearchHitPresenter;
use App\Site\Search\SiteSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Anlık arama önerileri (`/search/suggest/?q=`): Ctrl/Cmd+K paletini besleyen en çok 6 sonuçluk JSON.
 * Öneri sorguları günlüğe yazılmaz. Yanıt 60 saniye ortak önbellekte tutulur ve ETag taşır (aynı sorguya 304 döner);
 * uç dizinlenmez.
 */
final class SearchSuggestController extends Controller
{
    private const MAX_AGE_SECONDS = 60;

    /** Önerideki özet parçasının en çok uzunluğu (karakter). */
    private const EXCERPT_LENGTH = 110;

    public function __invoke(Request $request, SiteSearch $search, SearchHitPresenter $presenter, string $siteLocale): JsonResponse
    {
        $query = $search->sanitize(is_string($request->query('q')) ? $request->query('q') : '');
        $suggestions = $search->suggest($query, $siteLocale);

        $response = response()->json([
            'query' => $query,
            'status' => trans_choice('site_search.status', count($suggestions['hits']), [], $siteLocale),
            'hits' => array_map(
                fn ($hit): array => $presenter->present($hit, $suggestions['tokens'], $siteLocale, self::EXCERPT_LENGTH)->toSuggestion(),
                $suggestions['hits'],
            ),
        ])->header('Cache-Control', 'public, max-age='.self::MAX_AGE_SECONDS)
            ->header('X-Robots-Tag', 'noindex');

        $response->setEtag(md5((string) $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }
}
