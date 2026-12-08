<?php

namespace App\Site\Routing;

use App\Models\Cms\ContentTranslation;

/**
 * Dil satırı (sayfa/yazı/profil çevirisi) değişince, yol dizinini o dil için eşitler.
 * Yalnız yolu etkileyen alanlar (slug, durum, yayın anı) değiştiğinde çalışır.
 */
final class TranslationObserver
{
    public function __construct(private readonly SiteRouteRegistrar $routes) {}

    public function saved(ContentTranslation $translation): void
    {
        if ($translation->wasRecentlyCreated || $translation->wasChanged(['slug', 'status', 'published_at'])) {
            $this->routes->syncWithDependents($translation->content(), [$translation->locale]);
        }
    }

    public function deleted(ContentTranslation $translation): void
    {
        $this->routes->syncWithDependents($translation->content(), [$translation->locale]);
    }
}
