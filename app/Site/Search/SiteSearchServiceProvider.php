<?php

namespace App\Site\Search;

use App\Models\Cms\FaqGroup;
use App\Models\Cms\FaqItem;
use App\Models\Module;
use App\Models\Plan;
use App\Site\Publishing\Events\ContentPublished;
use App\Site\Publishing\Events\ContentUnpublished;
use App\Site\Search\Console\SearchReindexCommand;
use App\Site\Search\Engines\DatabaseSearchEngine;
use App\Site\Search\Engines\MeilisearchEngine;
use App\Site\Search\Engines\SearchEngine;
use App\Site\Search\Listeners\SyncCatalogAndFaqDocuments;
use App\Site\Search\Listeners\SyncSearchDocument;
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

        if ($this->app->runningInConsole()) {
            $this->commands([SearchReindexCommand::class]);
        }
    }
}
