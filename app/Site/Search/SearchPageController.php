<?php

namespace App\Site\Search;

use App\Http\Controllers\Controller;
use App\Site\Rendering\PageResponder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Arama sonuç sayfası ucu (`site.search`): sabit `search` yolunu yol dizinindeki arama sayfasına çözer ve sayfayı
 * `SearchHandler` basar. Ayrı bir uç olmasının nedeni hız sınırıdır; sayfa içeriği, SEO ve dil çevirileri sıradan
 * bir CMS sayfası gibi panelden gelir. Sorgulu yanıtlara başlık düzeyinde de `noindex, follow` eklenir.
 */
final class SearchPageController extends Controller
{
    public function __invoke(Request $request, PageResponder $responder, SearchPageBuilder $builder, string $siteLocale): Response
    {
        $response = $responder->respond($request, $siteLocale, (string) config('site.segments.search'));

        if ($response->isSuccessful() && $builder->queryFrom($request->query()) !== '') {
            $response->headers->set('X-Robots-Tag', 'noindex, follow');
        }

        return $response;
    }
}
