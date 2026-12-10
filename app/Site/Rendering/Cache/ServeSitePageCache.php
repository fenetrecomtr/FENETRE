<?php

namespace App\Site\Rendering\Cache;

use App\Site\Blocks\BlockWindow;
use App\Site\Rendering\ResolveSiteLocale;
use App\Site\Seo\Markdown\MarkdownNegotiator;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sayfa yakalayıcı ve Markdown ikizi için sunucu tarafı önbellek ara katmanı (`ResolveSiteLocale`'den SONRA çalışır).
 * Yalnız sorgusuz (ikinci ve sonraki liste sayfasının `?page=N` sorgusu ve izleme parametreleri hariç) GET ve HEAD isteklerinde ve yalnız 200
 * yanıtlarda devreye girer. Çerez denetlenmez: güvenlik, bu rota grubunun oturumsuz olmasındandır (yanıt çereze bağlı değildir). Girdiyi yalnız GET yazar (HEAD yanıtının gövdesi boştur); HEAD var olan girdiden sunulur.
 * Yönlendirme, 404/410, önizleme ve alan uçları (form, arama, akış) önbelleğe alınmaz. İsabette
 * tarayıcı doğrulayıcıları (ETag/Last-Modified) yine işler ve 304 döner. `X-Page-Cache: hit|miss` başlığı hata ayıklama içindir.
 *
 * Çizimde zamanlanmış bloğa bakıldıysa (`BlockWindow`) hem girdinin ömrü hem de paylaşımlı önbellek süreleri
 * (`max-age` + `stale-while-revalidate`) bloğun bir sonraki pencere anını aşamaz.
 */
final class ServeSitePageCache
{
    /** Önbelleğe girebilen rota adları. */
    private const ROUTES = ['site.page', 'site.markdown'];

    /** Önbelleğe girebilen sayfa numarası: 2 ve üstü, baştaki sıfır olmadan (birinci sayfanın adresi sorgusuzdur). */
    private const CACHEABLE_PAGE = '/^(?:[2-9]|[1-9][0-9]{1,8})$/D';

    public function __construct(
        private readonly PageCache $cache,
        private readonly MarkdownNegotiator $negotiator,
        private readonly BlockWindow $window,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->window->reset();

        if (! $this->cacheable($request)) {
            return $this->limit($next($request), $this->window->nextChange()?->getTimestamp());
        }

        $key = $this->cache->key(
            $this->isMarkdown($request) ? 'markdown' : 'html',
            $request->getSchemeAndHttpHost(),
            (string) $request->attributes->get(ResolveSiteLocale::LOCALE),
            (string) $request->attributes->get(ResolveSiteLocale::PATH),
            max(1, (int) $request->query('page', 1)),
        );

        $entry = $this->cache->get($key);

        if ($entry !== null) {
            return $this->hit($request, $entry);
        }

        $response = $next($request);
        $expires = $this->window->nextChange()?->getTimestamp();
        $this->limit($response, $expires);

        // HEAD yanıtının gövdesi yönlendiricide boşaltılmıştır: saklanırsa sonraki GET boş sayfa alırdı.
        if ($request->isMethod('GET') && $response->getStatusCode() === 200 && ! str_contains((string) $response->headers->get('Cache-Control'), 'no-store')) {
            $this->cache->put($key, (string) $response->getContent(), $response->headers->all(), $expires);
        }

        $response->headers->set('X-Page-Cache', 'miss');

        return $response;
    }

    private function cacheable(Request $request): bool
    {
        if (! $this->cache->enabled() || ! $request->isMethodCacheable() || ! in_array($request->route()?->getName(), self::ROUTES, true)) {
            return false;
        }

        $query = $this->significantQuery($request);

        if (! array_key_exists('page', $query)) {
            return $query === [];
        }

        return count($query) === 1 && is_string($query['page']) && preg_match(self::CACHEABLE_PAGE, $query['page']) === 1;
    }

    /**
     * Sorgu dizesinden izleme parametreleri (`site.page_cache.ignored_query`) çıkarılmış hâli.
     *
     * @return array<string, mixed>
     */
    private function significantQuery(Request $request): array
    {
        $ignored = (array) config('site.page_cache.ignored_query', []);

        return array_filter(
            $request->query(),
            fn (string|int $name): bool => ! Str::is($ignored, (string) $name),
            ARRAY_FILTER_USE_KEY,
        );
    }

    private function isMarkdown(Request $request): bool
    {
        return $request->route()?->getName() === 'site.markdown' || $this->negotiator->wants($request);
    }

    /** @param  array{body: string, headers: array<string, string>, expires: int|null}  $entry */
    private function hit(Request $request, array $entry): Response
    {
        $response = $this->limit(response($entry['body'], 200, [...$entry['headers'], 'X-Page-Cache' => 'hit']), $entry['expires']);
        $response->isNotModified($request);

        return $response;
    }

    /** Paylaşımlı yanıtın tazelik ve bayat sunum süresini `$expires` anına sığdırır. */
    private function limit(Response $response, ?int $expires): Response
    {
        $headers = $response->headers;

        if ($expires === null || ! $headers->hasCacheControlDirective('public') || ! $headers->hasCacheControlDirective('max-age')) {
            return $response;
        }

        $remaining = max(0, $expires - now()->getTimestamp());
        $maxAge = min((int) $headers->getCacheControlDirective('max-age'), $remaining);
        $headers->addCacheControlDirective('max-age', (string) $maxAge);

        if ($headers->hasCacheControlDirective('stale-while-revalidate')) {
            $headers->addCacheControlDirective('stale-while-revalidate', (string) min((int) $headers->getCacheControlDirective('stale-while-revalidate'), $remaining - $maxAge));
        }

        return $response;
    }
}
