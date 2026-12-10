<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Site\Seo\Sitemap\SitemapBuilder;
use App\Site\Seo\Sitemap\SitemapSource;
use App\Site\Seo\Sitemap\SitemapXml;
use App\Support\Seo\SeoEpoch;
use App\Support\Seo\SiteIdentity;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Site haritası uçları: `/sitemap.xml` (indeks) ve `/sitemaps/{dil}-{kaynak}-{n}.xml` (en çok 5000 adres).
 * Çıktı SEO sayacına (`SeoEpoch`) bağlı önbelleğe alınır; yayın/SEO değişince kendiliğinden yenilenir.
 * Yanıtlar ETag ve Last-Modified taşır, koşullu isteklere 304 döner.
 */
final class SeoSitemapController extends Controller
{
    public function index(Request $request, SitemapBuilder $builder, SitemapXml $xml, SiteIdentity $identity): Response
    {
        $document = $this->cached('index', function () use ($builder, $xml, $identity): array {
            $parts = array_map(fn (array $part): array => [
                'loc' => $identity->url(sprintf('sitemaps/%s-%s-%d.xml', $part['locale'], $part['source']->value, $part['number'])),
                'lastmod' => $part['lastmod'],
            ], $builder->parts());

            return ['xml' => $xml->index($parts), 'modified' => $this->latest(array_column($parts, 'lastmod'))];
        });

        return $this->respond($request, $document);
    }

    public function part(Request $request, SitemapBuilder $builder, SitemapXml $xml, string $part): Response
    {
        [$locale, $source, $number] = explode('-', $part);
        $source = SitemapSource::tryFrom($source);

        // Kanonik olmayan yazım (`tr-pages-01`) aynı parçanın ikinci önbellek satırını açmasın: sayı başında sıfırsız olmalı.
        abort_unless(ctype_digit($number) && (string) (int) $number === $number, 404);

        // Rastgele (var olmayan) parça adı pahalı üretime ve önbellek satırına yol açmaz: yalnız dizinde
        // listelenen parçalar üretilir; dizin kendisi SEO sayacına bağlı tek bir önbellek girdisidir.
        abort_unless($source !== null && $this->partExists($builder, $locale, $source, (int) $number), 404);

        $document = $this->cached('part:'.$part, function () use ($builder, $xml, $locale, $source, $number): array {
            $entries = $builder->part($locale, $source, (int) $number);

            return [
                'xml' => $xml->urlset($entries),
                'modified' => $this->latest(collect($entries)->pluck('lastmod')->all()),
            ];
        });

        return $this->respond($request, $document);
    }

    /** Parça, site haritası dizininde listeleniyor mu? (önbellekli) */
    private function partExists(SitemapBuilder $builder, string $locale, SitemapSource $source, int $number): bool
    {
        $key = 'site-sitemap:'.SeoEpoch::current().':part-keys';
        $keys = Cache::get($key);

        if (! is_array($keys)) {
            $keys = array_map(
                fn (array $item): string => sprintf('%s-%s-%d', $item['locale'], $item['source']->value, $item['number']),
                $builder->parts(),
            );
            Cache::put($key, $keys, (int) config('seo.cache_seconds'));
        }

        return in_array(sprintf('%s-%s-%d', $locale, $source->value, $number), $keys, true);
    }

    /**
     * @param  callable(): array{xml: string, modified: int|null}  $build
     * @return array{xml: string, modified: int|null}
     */
    private function cached(string $key, callable $build): array
    {
        $cacheKey = 'site-sitemap:'.SeoEpoch::current().':'.$key;
        $document = Cache::get($cacheKey);

        // Eski biçimde (tarih nesneli) yazılmış girdi geçersizdir; yeniden üretilir.
        if (is_array($document) && is_string($document['xml'] ?? null) && array_key_exists('modified', $document) && (is_int($document['modified']) || $document['modified'] === null)) {
            return ['xml' => $document['xml'], 'modified' => $document['modified']];
        }

        $document = $build();
        Cache::put($cacheKey, $document, (int) config('seo.cache_seconds'));

        return $document;
    }

    /** @param  array{xml: string, modified: int|null}  $document */
    private function respond(Request $request, array $document): Response
    {
        $response = response($document['xml'], 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
        $response->setPublic();
        $response->setMaxAge((int) config('seo.cache_seconds'));
        $response->setEtag(md5($document['xml']));

        if ($document['modified'] !== null) {
            $response->setLastModified(CarbonImmutable::createFromTimestamp($document['modified']));
        }

        $response->isNotModified($request);

        return $response;
    }

    /**
     * En yeni değişiklik anı (Unix zamanı). Önbelleğe yalnız düz değer yazılır: `cache.serializable_classes` kapalı
     * olduğundan tarih nesnesi geri okunurken `__PHP_Incomplete_Class` olur ve ikinci istek 500 verirdi.
     *
     * @param  array<int, mixed>  $dates
     */
    private function latest(array $dates): ?int
    {
        $latest = collect($dates)->filter()->map(fn (mixed $date): int => CarbonImmutable::parse($date)->getTimestamp())->max();

        return $latest === null ? null : (int) $latest;
    }
}
