<?php

use App\Support\Security\SudoMode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature', 'Unit');

// Mimari ve hijyen testleri yalnızca dosya sistemini tarar; veritabanı sıfırlaması gerektirmez.
pest()->extend(TestCase::class)->in('Architecture');

/**
 * Oturumdaki kullanıcı için sudo penceresini gerçek akışla (parola doğrulama) açar.
 * Fabrika kullanıcılarının parolası `password`'dür.
 */
function withSudo(): void
{
    expect(SudoMode::confirm(auth()->user(), 'password'))->toBeTrue();
}

/**
 * Rota dosyasını verilen hata ayıklama/ortam koşuluyla yeniden yükler. Önyüklemede kayıtlı rehber rotaları atılır ve
 * dosya koşula göre baştan değerlendirilir; kalan rotalar (site yakalayıcısı dahil) rehberden SONRA eklenir (gerçek sıra).
 */
function loadStyleguideRoutes(bool $debug, string $environment): void
{
    config(['app.debug' => $debug]);
    app()['env'] = $environment;

    $others = collect(app('router')->getRoutes()->getRoutes())
        ->reject(fn ($route): bool => str_starts_with((string) $route->getName(), 'design-system.'));

    $routes = new RouteCollection;
    app('router')->setRoutes($routes);
    app('url')->setRoutes($routes);

    Route::middleware('web')->group(base_path('routes/web/design-system.php'));

    $others->each(fn ($route) => $routes->add($route));

    $routes->refreshNameLookups();
    $routes->refreshActionLookups();
}
