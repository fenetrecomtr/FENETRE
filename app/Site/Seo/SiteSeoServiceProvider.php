<?php

namespace App\Site\Seo;

use App\Enums\Cms\CatalogSubject;
use App\Site\Catalog\PriceBook;
use App\Site\Publishing\Events\ContentPublished;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Seo\IndexNow\IndexNowNotifier;
use App\Site\Seo\Sources\FaqContentSource;
use App\Site\Seo\Sources\LinkedCatalogContentSource;
use App\Site\Seo\Sources\PageContentSource;
use App\Site\Seo\Sources\PostContentSource;
use App\Support\Seo\Geo\Sources\ContentSourceRegistry;
use App\Support\Seo\SeoEpochMemo;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Genel site SEO/GEO bağları: sayfa, yazı ve SSS içerik kaynaklarını llms dosyalarına kaydeder, plan/modül
 * bağlantılarını yol dizinine yönlendirir, yayımlanan içeriği IndexNow kuyruğuna ekleyen dinleyiciyi bağlar. `SiteServiceProvider` tarafından kaydedilir.
 */
final class SiteSeoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // İstek (kuyruk işi) kapsamlı bellekler: tek çizimde sayaç ve fiyat önbelleği aynı satırdan tekrar tekrar okunmaz.
        $this->app->scoped(SeoEpochMemo::class);
        $this->app->scoped(PriceBook::class);
    }

    public function boot(): void
    {
        $this->callAfterResolving(ContentSourceRegistry::class, function (ContentSourceRegistry $registry): void {
            $urls = $this->app->make(SiteUrlGenerator::class);

            foreach ([CatalogSubject::Plan->value => 'plans', CatalogSubject::Module->value => 'modules'] as $subject => $key) {
                $inner = $registry->all()->get($key);

                if ($inner !== null) {
                    $registry->register(new LinkedCatalogContentSource($inner, CatalogSubject::from($subject), $urls));
                }
            }

            foreach ([PageContentSource::class, PostContentSource::class, FaqContentSource::class] as $source) {
                $registry->register($this->app->make($source));
            }
        });

        Event::listen(ContentPublished::class, IndexNowNotifier::class);
    }
}
