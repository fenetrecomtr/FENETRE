<?php

namespace App\Site\Performance;

use App\Http\Middleware\SiteServiceWorkerScript;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

/**
 * Genel site yüzeyinin hizmet işçisi betiği ara katmanını `web` grubuna bağlar. `SiteServiceProvider` tarafından kaydedilir.
 */
final class PerformanceServiceProvider extends ServiceProvider
{
    public function boot(Router $router): void
    {
        $router->pushMiddlewareToGroup('web', SiteServiceWorkerScript::class);
    }
}
