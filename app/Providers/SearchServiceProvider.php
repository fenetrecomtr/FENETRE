<?php

namespace App\Providers;

use App\Livewire\Search\CommandPalette;
use App\Services\Search\Panel\Commands\PaletteNavigation;
use App\Services\Search\Panel\Console\SearchReindexCommand;
use App\Services\Search\Panel\SearchDocumentRegistry;
use App\Services\Search\Panel\SearchDocumentSyncer;
use App\Services\Search\Panel\SearchIndexInvalidation;
use App\Services\Search\SearchDocumentSearcher;
use App\Services\Search\SearchEngineHealth;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * Panel ve site araması: Scout motoru seçimi, arama belgesi kayıt defteri, komut paleti ve kısayol kayıtları.
 *
 * Bu sınıf ortak bir kayıt noktasıdır; arama görevi servis bağlarını `register()`, dinleyicileri `boot()` içine ekler.
 */
class SearchServiceProvider extends ServiceProvider
{
    /** Servis bağlarını kaydeder. */
    public function register(): void
    {
        $this->app->singleton(SearchEngineHealth::class);

        // Aramanın "veritabanı motoruna düştü" durumu istek boyunca tutulur; testlerde de her istekte yeni örnek.
        $this->app->scoped(SearchDocumentSearcher::class);

        // Palet statik bölümleri (gezinme/ayarlar) istek başına bir kez hesaplanır.
        $this->app->scoped(PaletteNavigation::class);
        $this->app->singleton(SearchDocumentRegistry::class);
    }

    /** Dinleyici ve kayıtları başlatır. */
    public function boot(): void
    {
        Livewire::component('search.command-palette', CommandPalette::class);

        // Kaynak kayıt değişimleri arama dizinine yansır (işlem tamamlandıktan sonra, hata kaydı bozmaz).
        SearchIndexInvalidation::register($this->app->make(SearchDocumentRegistry::class), $this->app->make(SearchDocumentSyncer::class));

        if ($this->app->runningInConsole()) {
            $this->commands([SearchReindexCommand::class]);
        }
    }
}
