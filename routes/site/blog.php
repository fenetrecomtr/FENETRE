<?php

use App\Site\Blog\Feed\FeedController;
use App\Site\Routing\SiteRoute;

/*
|--------------------------------------------------------------------------
| Blog akışı (RSS)
|--------------------------------------------------------------------------
| `{blogPath}` blog dizin sayfasının dildeki yoludur (slug dile göre değişir); denetleyici yolu yol çözümleyiciyle doğrular.
| Yazı, kategori ve etiket sayfaları yol dizininden (`site.page`) gelir; bu dosya yalnız dosya benzeri uçları taşır.
*/

SiteRoute::get('{blogPath}/feed.xml', FeedController::class, 'blog.feed')
    ->where('blogPath', '.+')
    ->middleware('throttle:60,1');
