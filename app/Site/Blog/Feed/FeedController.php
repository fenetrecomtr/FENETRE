<?php

namespace App\Site\Blog\Feed;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Site\Routing\PathNormalizer;
use App\Site\Routing\RouteOutcome;
use App\Site\Routing\RouteResolver;
use App\Site\Settings\SiteSettings;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `/{dil}/{blog-yolu}/feed.xml` beslemesi. Blog dizin sayfasının yolu yol çözümleyiciyle bulunur (slug dile göre
 * değişir); sayfa o dilde yayımda değilse 404 verilir. Yanıt `ETag`/`Last-Modified` taşır ve koşullu isteğe 304 döner.
 *
 * Rota tanımı: `routes/site/blog.php` (`SiteRoute`: ana dilde `{blogPath}/feed.xml`, diğer dillerde `{siteLocale}/{blogPath}/feed.xml`; yol parçası `.+`).
 */
final class FeedController
{
    public function __invoke(Request $request, FeedBuilder $feed, RouteResolver $resolver, SiteSettings $settings, string $siteLocale, string $blogPath): Response
    {
        $resolution = $resolver->resolve($siteLocale, PathNormalizer::normalize($blogPath));
        $index = $resolution->outcome === RouteOutcome::Found && $resolution->routableType === 'cms_page'
            ? Page::query()->find($resolution->routableId)
            : null;

        if (! $index instanceof Page || $index->kind !== PageKind::BlogIndex || $index->publishedTranslationFor($siteLocale) === null) {
            abort(404);
        }

        $document = $feed->build($index, $siteLocale);

        $response = response($document->xml, 200)
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8')
            ->header('Cache-Control', sprintf('public, max-age=%d, stale-while-revalidate=%d', $settings->cache_max_age, $settings->cache_swr))
            ->header('Content-Language', $siteLocale);
        $response->setEtag(md5($document->xml));
        $response->setLastModified($document->lastModified);
        $response->isNotModified($request);

        return $response;
    }
}
