<?php

namespace App\Site\Routing;

use App\Models\Cms\SiteRoute;

/**
 * İçerikte elle yazılmış site içi bağlantıyı güncel adrese taşır: yol tarihçede (eski adres) kayıtlıysa sahibinin aynı dildeki
 * güncel yolu döner. Adres kuralı değişince (örn. iç içe yollardan düz yollara geçiş) içerik metinlerine dokunmadan bağlantılar
 * 301 sıçraması olmadan doğru adrese gider. Sorgu istek başına önbelleklenir (`scoped` kayıt).
 */
final class RouteForwarder
{
    /** @var array<string, string|null> "dil|yol" => güncel site yolu (taşınmıyorsa null). */
    private array $memo = [];

    public function __construct(private readonly SiteUrlPolicy $policy) {}

    /**
     * @param  string  $sitePath  Kanonik site yolu (`/hizmetlerimiz/web-tasarim/`, `/en/blog/post/`).
     * @return string|null Güncel kanonik site yolu; yol güncelse ya da tanınmıyorsa null.
     */
    public function forward(string $sitePath): ?string
    {
        [$locale, $path] = $this->policy->split($sitePath);
        $key = $locale.'|'.$path;

        if (array_key_exists($key, $this->memo)) {
            return $this->memo[$key];
        }

        $historic = SiteRoute::query()->where('locale', $locale)->where('path', $path)->where('is_current', false)->first();

        $current = $historic === null ? null : SiteRoute::query()
            ->where('locale', $locale)
            ->where('routable_type', $historic->routable_type)
            ->where('routable_id', $historic->routable_id)
            ->where('is_current', true)
            ->value('path');

        return $this->memo[$key] = $current === null ? null : $this->policy->path($locale, (string) $current);
    }
}
