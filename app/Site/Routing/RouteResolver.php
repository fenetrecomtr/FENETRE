<?php

namespace App\Site\Routing;

use App\Enums\Cms\PublishStatus;
use App\Models\Cms\Contracts\PublishableContent;
use App\Models\Cms\Redirect;
use App\Models\Cms\SiteRoute;
use App\Support\Seo\SeoEpoch;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Cache;

/**
 * Gelen (dil, yol) çiftini çözer. Sıra: (1) elle yönlendirmeler, (2) yol dizini (güncel -> bulundu,
 * eski yol -> 301 (hedef yeni URL şemasına göre `SiteUrlPolicy` ile üretilir), arşivlenmiş içeriğin eski yolu -> 410), (3) 404.
 * Sonuçlar SEO sürüm sayacıyla anahtarlı önbelleğe yazılır; içerik/slug değişimi sayacı artırdığından
 * elle temizlik gerekmez.
 */
final class RouteResolver
{
    public function __construct(private readonly SiteUrlPolicy $policy) {}

    /** Çözümleme sonucunun önbellekte kalma süresi (dakika). */
    private const CACHE_MINUTES = 10;

    public function resolve(string $locale, string $path): RouteResolution
    {
        $path = PathNormalizer::normalize($path);
        $key = sprintf('site:route:%d:%s:%s', SeoEpoch::current(), $locale, sha1($path));

        $resolved = Cache::get($key);

        if (! is_array($resolved)) {
            $resolution = $this->lookup($locale, $path);

            // 404 sonuçları önbelleğe yazılmaz: anonim istemci rastgele yollarla `cache` tablosunu şişiremez.
            if ($resolution->outcome === RouteOutcome::NotFound) {
                return $resolution;
            }

            $resolved = $resolution->toArray();
            Cache::put($key, $resolved, now()->addMinutes(self::CACHE_MINUTES));
        }

        return RouteResolution::fromArray($resolved);
    }

    private function lookup(string $locale, string $path): RouteResolution
    {
        return $this->matchRedirect($locale, $path)
            ?? $this->matchRoute($locale, $path)
            ?? RouteResolution::notFound();
    }

    private function matchRedirect(string $locale, string $path): ?RouteResolution
    {
        $redirect = Redirect::query()
            ->where('is_active', true)
            ->where('from_path', $path)
            ->whereIn('locale_scope', [$locale, '*'])
            // Dile özgü kural, tüm dilleri kapsayan kuraldan önce gelir.
            ->orderByRaw("CASE WHEN locale_scope = '*' THEN 1 ELSE 0 END")
            ->first();

        if ($redirect === null) {
            return null;
        }

        return $redirect->status_code->isGone()
            ? RouteResolution::gone()
            : RouteResolution::redirect((string) $redirect->to_url, $redirect->status_code->value, $redirect->getKey());
    }

    private function matchRoute(string $locale, string $path): ?RouteResolution
    {
        $route = SiteRoute::query()->where('locale', $locale)->where('path', $path)->first();

        if ($route === null) {
            return null;
        }

        if ($route->is_current) {
            return RouteResolution::found($route->routable_type, $route->routable_id);
        }

        $current = SiteRoute::query()
            ->where('locale', $locale)
            ->where('routable_type', $route->routable_type)
            ->where('routable_id', $route->routable_id)
            ->where('is_current', true)
            ->first();

        if ($current !== null) {
            return RouteResolution::redirect($this->policy->path($locale, $current->path), 301);
        }

        return $this->isArchived($route, $locale) ? RouteResolution::gone() : RouteResolution::notFound();
    }

    /** Eski yolun sahibi bu dilde arşivlenmişse kalıcı kaldırılmıştır (410); aksi halde yalnız yayından kalkmıştır (404). */
    private function isArchived(SiteRoute $route, string $locale): bool
    {
        $class = Relation::getMorphedModel($route->routable_type);
        $content = $class === null ? null : $class::query()->find($route->routable_id);

        return $content instanceof PublishableContent
            && method_exists($content, 'statusIn')
            && $content->statusIn($locale) === PublishStatus::Archived;
    }
}
