<?php

namespace App\Site\Routing;

use App\Models\Cms\SiteRoute;
use App\Support\Seo\SiteIdentity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

/**
 * Yayımlanmış içeriğin ve adlandırılmış site uçlarının adreslerini üretir. Yol biçimi `SiteUrlPolicy`'dedir
 * (ana dil öneksiz, diğer diller önekli, hep sonda `/`); mutlak adresler `SiteIdentity` kök adresiyle kurulur.
 * İçerik o dilde yayımda değilse null döner.
 */
final class SiteUrlGenerator
{
    /** Bellek sürümü: yol satırı her değiştiğinde artar; eski sürümden kalan istek içi bellek kullanılmaz. */
    private static int $generation = 0;

    /** @var array<string, array<string, string>> Bellek anahtarı => dil => site yolu (yalnız bu örneğin ömrü boyunca). */
    private array $alternatesMemo = [];

    private int $memoGeneration = 0;

    public function __construct(
        private readonly SiteIdentity $identity,
        private readonly SiteUrlPolicy $policy,
    ) {}

    /** Yol satırları değişti: tüm örneklerin istek içi belleği bir sonraki okumada atılır. */
    public static function invalidate(): void
    {
        self::$generation++;
    }

    /** İçeriğin dildeki güncel site yolu (`/blog/yazi/`, `/en/blog/post/`); yayımda değilse null. */
    public function path(Model $content, string $locale): ?string
    {
        return $this->alternates($content)[$locale] ?? null;
    }

    /** İçeriğin dildeki mutlak adresi; yayımda değilse null. */
    public function url(Model $content, string $locale): ?string
    {
        $path = $this->path($content, $locale);

        return $path === null ? null : $this->identity->url($path);
    }

    /** İçeriğin dildeki Markdown ikizinin mutlak adresi (`/iletisim.md`, dil kökü için `/index.md`); yayımda değilse null. */
    public function markdownUrl(Model $content, string $locale): ?string
    {
        $route = $this->currentRoute($content, $locale);

        return $route === null ? null : $this->identity->url($this->policy->markdownPath($locale, $route->path));
    }

    /**
     * İçeriğin yayımda olduğu her dilin güncel yolu (hreflang ve dil değiştirici kaynağı).
     *
     * @return array<string, string> Dil => site yolu.
     */
    public function alternates(Model $content): array
    {
        $this->resetMemoIfStale();

        $key = $content->getMorphClass().':'.$content->getKey();

        return $this->alternatesMemo[$key] ??= SiteRoute::query()
            ->where('routable_type', $content->getMorphClass())
            ->where('routable_id', $content->getKey())
            ->where('is_current', true)
            ->orderBy('locale')
            ->get(['locale', 'path'])
            ->mapWithKeys(fn (SiteRoute $route): array => [$route->locale => $this->policy->path($route->locale, $route->path)])
            ->all();
    }

    /**
     * Bir içerik listesinin yollarını TEK sorguda önbelleğe alır (liste çizerken içerik başına sorgu atılmasın).
     * Sonraki `path()`/`url()`/`alternates()` çağrıları bu hafızadan döner; yolu olmayan içerik boş dizi alır.
     *
     * @param  iterable<Model>  $contents  Aynı türden içerikler
     */
    public function prime(iterable $contents): void
    {
        $this->resetMemoIfStale();

        $pending = [];

        foreach ($contents as $content) {
            $key = $content->getMorphClass().':'.$content->getKey();

            if (! isset($this->alternatesMemo[$key])) {
                $pending[$content->getMorphClass()][$content->getKey()] = $key;
            }
        }

        foreach ($pending as $type => $keys) {
            $routes = SiteRoute::query()
                ->where('routable_type', $type)
                ->whereIn('routable_id', array_keys($keys))
                ->where('is_current', true)
                ->orderBy('locale')
                ->get(['routable_id', 'locale', 'path']);

            foreach ($keys as $id => $key) {
                $this->alternatesMemo[$key] = $routes->where('routable_id', $id)
                    ->mapWithKeys(fn (SiteRoute $route): array => [$route->locale => $this->policy->path($route->locale, $route->path)])
                    ->all();
            }
        }
    }

    /** Yol hafızası, `forgetMemo` sonrası (nesil değişince) boşaltılır. */
    private function resetMemoIfStale(): void
    {
        if ($this->memoGeneration !== self::$generation) {
            $this->alternatesMemo = [];
            $this->memoGeneration = self::$generation;
        }
    }

    /** Dil içindeki yoldan mutlak adres: yol dizinine gitmeden sabit yollar (arama, teşekkür) için. */
    public function absolute(string $locale, string $path = ''): string
    {
        return $this->identity->url($this->policy->path($locale, $path));
    }

    /**
     * Adlandırılmış site ucunun (`SiteRoute` ile kayıtlı, `site.` önekli ad) dildeki site yolu. Ana dil için öneksiz,
     * diğer diller için önekli kayıt seçilir; sayfa benzeri yollara sonda `/` eklenir. Sorgu parametreleri korunur.
     *
     * @param  array<string, mixed>  $parameters  Rota parametreleri ve (kalanlar) sorgu dizgesi.
     */
    public function route(string $name, string $locale, array $parameters = []): string
    {
        unset($parameters['siteLocale']);

        $localized = ! $this->policy->isDefault($locale);
        $routeName = $localized ? $name.SiteRouteRegistration::LOCALIZED_SUFFIX : $name;

        if (! Route::has($routeName)) {
            return $this->policy->path($locale);
        }

        $url = route($routeName, $localized ? ['siteLocale' => $locale, ...$parameters] : $parameters, false);
        [$path, $query] = array_pad(explode('?', $url, 2), 2, null);

        $path = $this->policy->isFileLike($path) ? $path : rtrim($path, '/').'/';

        return $path.($query === null ? '' : '?'.$query);
    }

    /** @return SiteRoute|null İçeriğin dildeki güncel yol satırı. */
    private function currentRoute(Model $content, string $locale): ?SiteRoute
    {
        return SiteRoute::query()
            ->where('routable_type', $content->getMorphClass())
            ->where('routable_id', $content->getKey())
            ->where('locale', $locale)
            ->where('is_current', true)
            ->first();
    }
}
