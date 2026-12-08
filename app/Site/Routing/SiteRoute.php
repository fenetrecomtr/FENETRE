<?php

namespace App\Site\Routing;

use Closure;
use Illuminate\Support\Facades\Route;

/**
 * Genel site uçlarını URL şemasına uygun kaydeder (`routes/site/*.php` dosyaları bunu kullanır).
 *
 * Her uç İKİ rota olarak yazılır: ana dil öneksiz (`site.{ad}`), diğer diller `{siteLocale}` önekli
 * (`site.{ad}.localized`; `siteLocale` yalnız ana dil dışı dil kodlarını eşler). Öneksiz rotada `siteLocale` varsayılan
 * parametre olarak ana dile sabitlenir ve `SiteLocaleParameterFirst` onu ilk sıraya alır; denetleyiciler her iki durumda da
 * `string $siteLocale` ilk parametreyle alır (örn. `__invoke(string $siteLocale, string $form)`).
 * Önekli kayıt önce yapılır: `/en/x` hiçbir zaman ana dildeki `en/x` yoluyla karışmaz.
 *
 * Kullanım:  SiteRoute::get('search', SearchController::class, 'search')->middleware('throttle:60,1');
 *            Adresi üretmek için `SiteUrlGenerator::route('site.search', $locale)`.
 */
final class SiteRoute
{
    /** Tüm site rota adlarının öneki (`CspNonce` `site.` rotalarını nonce dışı bırakır; değiştirilmemelidir). */
    public const NAME_PREFIX = 'site.';

    /** @param  array<int, string>|string|Closure  $action */
    public static function get(string $uri, array|string|Closure $action, string $name): SiteRouteRegistration
    {
        return self::register(['GET', 'HEAD'], $uri, $action, $name);
    }

    /** @param  array<int, string>|string|Closure  $action */
    public static function post(string $uri, array|string|Closure $action, string $name): SiteRouteRegistration
    {
        return self::register(['POST'], $uri, $action, $name);
    }

    /**
     * @param  list<string>  $methods
     * @param  array<int, string>|string|Closure  $action
     */
    private static function register(array $methods, string $uri, array|string|Closure $action, string $name): SiteRouteRegistration
    {
        $policy = app(SiteUrlPolicy::class);
        $uri = trim($uri, '/');

        $localized = Route::match($methods, '{siteLocale}/'.$uri, $action)
            ->where('siteLocale', $policy->prefixPattern())
            ->name(self::NAME_PREFIX.$name.SiteRouteRegistration::LOCALIZED_SUFFIX);

        $default = Route::match($methods, $uri, $action)
            ->defaults('siteLocale', $policy->defaultLocale())
            ->middleware(SiteLocaleParameterFirst::class)
            ->name(self::NAME_PREFIX.$name);

        return new SiteRouteRegistration($default, $localized);
    }
}
