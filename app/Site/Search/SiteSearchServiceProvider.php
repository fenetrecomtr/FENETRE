<?php

namespace App\Site\Search;

use App\Models\Cms\CatalogProfile;
use App\Models\Cms\FaqGroup;
use App\Models\Cms\FaqItem;
use App\Models\Cms\Page;
use App\Models\Cms\Post;
use App\Models\Cms\SeoMeta;
use App\Models\Module;
use App\Models\Plan;
use App\Site\Publishing\Events\ContentPublished;
use App\Site\Publishing\Events\ContentUnpublished;
use App\Site\Search\Console\SearchReindexCommand;
use App\Site\Search\Engines\DatabaseSearchEngine;
use App\Site\Search\Engines\MeilisearchEngine;
use App\Site\Search\Engines\SearchEngine;
use App\Site\Search\Listeners\SyncCatalogAndFaqDocuments;
use App\Site\Search\Listeners\SyncRoutedSearchDocuments;
use App\Site\Search\Listeners\SyncSearchDocument;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Genel site araması: motor seçimi (`SCOUT_DRIVER`), yayın olaylarına bağlı dizinleme ve yeniden kurma komutu.
 * `SiteServiceProvider` tarafından kaydedilir.
 */
final class SiteSearchServiceProvider extends ServiceProvider
{
    /** Yayın olayı üretmeyen, değişince dizini etkileyen modeller. */
    private const WATCHED = [FaqItem::class, FaqGroup::class, Plan::class, Module::class];

    /** Yol dizinine bağlı, arama belgesi üreten modeller. */
    private const ROUTED = [Page::class, Post::class, CatalogProfile::class];

    public function register(): void
    {
        $this->app->singleton(SearchEngine::class, fn ($app): SearchEngine => $app->make(
            config('scout.driver') === 'meilisearch' ? MeilisearchEngine::class : DatabaseSearchEngine::class,
        ));
    }

    public function boot(): void
    {
        Event::listen([ContentPublished::class, ContentUnpublished::class], SyncSearchDocument::class);

        foreach (self::WATCHED as $model) {
            $model::saved(fn ($changed) => $this->app->make(SyncCatalogAndFaqDocuments::class)->saved($changed));
            $model::deleting(fn ($changed) => $this->app->make(SyncCatalogAndFaqDocuments::class)->deleting($changed));
        }

        // Yayın akışı dışındaki doğrudan kayıtlar (silme, geri yükleme, slug/üst sayfa, SEO): dizinde eski ya da silinmiş belge kalmaz.
        foreach (self::ROUTED as $model) {
            $model::saved(fn ($changed) => $this->app->make(SyncRoutedSearchDocuments::class)->saved($changed));
            $model::deleted(fn ($changed) => $this->app->make(SyncRoutedSearchDocuments::class)->deleted($changed));

            // Geri yükleme (yalnız yumuşak silinen modeller): yol dizini `restored` olayında kurulduğu için belge de bu olayda yazılır.
            if (in_array(SoftDeletes::class, class_uses_recursive($model), true)) {
                $model::restored(fn ($changed) => $this->app->make(SyncRoutedSearchDocuments::class)->saved($changed));
            }
        }

        SeoMeta::saved(fn (SeoMeta $seo) => $this->app->make(SyncRoutedSearchDocuments::class)->seoSaved($seo));

        if ($this->app->runningInConsole()) {
            $this->commands([SearchReindexCommand::class]);
        }
    }
}
