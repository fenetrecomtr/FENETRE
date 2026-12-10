<?php

namespace App\Site\Search\Listeners;

use App\Models\Cms\CatalogProfile;
use App\Models\Cms\Page;
use App\Models\Cms\Post;
use App\Models\Cms\SeoMeta;
use App\Site\Routing\SiteRouteRegistrar;
use App\Site\Search\SearchIndexer;
use Illuminate\Database\Eloquent\Model;

/**
 * Yayın olayı dışındaki doğrudan kayıtları arama dizinine taşır: silme, geri yükleme, slug/üst sayfa değişimi ve SEO
 * (`robots_index`) değişimi. Bir sayfanın yolu değişince ya da sayfa kalkınca alt sayfaların ve ona bağlı yazı/profillerin
 * adresi de değişir; bu yüzden bağlı içerikler de yeniden eşitlenir (silinmiş içerik dizinde kalmaz).
 *
 * Gözlemciler `SiteSearchServiceProvider` içinde, yol dizinini eşitleyen `RoutableObserver`dan SONRA bağlanır: belge adresi
 * güncel yol dizininden okunur.
 */
final class SyncRoutedSearchDocuments
{
    public function __construct(
        private readonly SearchIndexer $indexer,
        private readonly SiteRouteRegistrar $routes,
    ) {}

    /** Sayfa, yazı ya da profil kaydedildi veya geri yüklendi. */
    public function saved(Page|Post|CatalogProfile $content): void
    {
        $this->resync($content);
    }

    /** Sayfa, yazı ya da profil silindi: kendi belgeleri düşer, bağlı içeriklerin belgeleri yeniden eşitlenir. */
    public function deleted(Page|Post|CatalogProfile $content): void
    {
        $this->indexer->forgetAll($content);
        $this->resyncDependents($content);
    }

    /** SEO kaydı değişti: `robots_index` yüzünden sahibinin belgesi eklenir ya da düşer. */
    public function seoSaved(SeoMeta $seo): void
    {
        $owner = $seo->seoable;

        if ($owner instanceof Page || $owner instanceof Post || $owner instanceof CatalogProfile) {
            $this->indexer->syncAll($owner);
        }
    }

    private function resync(Page|Post|CatalogProfile $content): void
    {
        $this->indexer->syncAll($content);
        $this->resyncDependents($content);
    }

    private function resyncDependents(Model $content): void
    {
        foreach ($this->routes->dependentsOf($content) as $dependent) {
            if ($dependent instanceof Page || $dependent instanceof Post || $dependent instanceof CatalogProfile) {
                $this->indexer->syncAll($dependent);
            }
        }
    }
}
