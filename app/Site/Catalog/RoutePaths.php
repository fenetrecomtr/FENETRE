<?php

namespace App\Site\Catalog;

use App\Models\Cms\SiteRoute;
use App\Site\Routing\SiteUrlPolicy;

/**
 * Birden çok içeriğin dildeki güncel site yolunu TEK sorguyla verir (liste sayfalarında içerik başına
 * sorgu atılmasın diye). Yalnız o dilde yayımda olan içeriğin yolu vardır; yayımda olmayan içerik sonuçta yer almaz.
 */
final class RoutePaths
{
    public function __construct(private readonly SiteUrlPolicy $policy) {}

    /**
     * @param  string  $morph  İçerik takma adı (`cms_post`, `cms_catalog_profile`...).
     * @param  iterable<int>  $ids  İçerik kimlikleri.
     * @return array<int, string> İçerik kimliği => dil önekli site yolu.
     */
    public function for(string $morph, iterable $ids, string $locale): array
    {
        $ids = collect($ids)->unique()->values()->all();

        if ($ids === []) {
            return [];
        }

        return SiteRoute::query()
            ->where('routable_type', $morph)
            ->whereIn('routable_id', $ids)
            ->where('locale', $locale)
            ->where('is_current', true)
            ->get(['routable_id', 'path'])
            ->mapWithKeys(fn (SiteRoute $route): array => [$route->routable_id => $this->policy->path($locale, $route->path)])
            ->all();
    }
}
