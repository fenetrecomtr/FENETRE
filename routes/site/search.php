<?php

use App\Http\Controllers\Site\SearchSuggestController;
use App\Site\Routing\SiteRoute;
use App\Site\Search\SearchPageController;

/*
|--------------------------------------------------------------------------
| Site araması: sonuç sayfası ve anlık öneri (JSON)
|--------------------------------------------------------------------------
| Sonuç sayfası panelden yönetilen "arama" sayfasıdır (`SearchHandler`); sorgulu (`?q=`) istekler sunucu önbelleğine alınmaz.
| Öneri ucu Ctrl/Cmd+K komut paletini besler; en çok altı sonuç döner ve sorgu günlüğüne yazılmaz.
*/

SiteRoute::get('search', SearchPageController::class, 'search')
    ->middleware('throttle:60,1');

SiteRoute::get('search/suggest', SearchSuggestController::class, 'search.suggest')
    ->middleware('throttle:120,1');
