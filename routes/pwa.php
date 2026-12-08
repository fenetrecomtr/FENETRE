<?php

// PWA uçları: manifest, service worker, çevrimdışı sayfa, ikonlar ve Digital Asset Links.
// Tümü oturumsuz ve çerezsizdir: aksi halde her manifest/SW isteği `sessions` tablosuna satır yazar ve
// `Set-Cookie` döndürerek herkese açık önbelleği bozar.

use App\Http\Controllers\Pwa\AssetLinksController;
use App\Http\Controllers\Pwa\IconController;
use App\Http\Controllers\Pwa\ManifestController;
use App\Http\Controllers\Pwa\OfflinePageController;
use App\Http\Controllers\Pwa\ServiceWorkerController;
use App\Support\Panel\PanelPath;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::withoutMiddleware([
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    ShareErrorsFromSession::class,
    PreventRequestForgery::class,
])->group(function (): void {
    // Yönetim paneli yüzeyi. Özel panel adresinde uçlar panelin altına taşınır: manifest ve betik panel yolunu
    // içerir, herkesin bildiği sabit bir adreste durursa özel adresi açığa vururdu.
    $panelApp = PanelPath::isDefault() ? 'pwa/admin' : PanelPath::current().'/pwa';

    Route::get($panelApp.'/manifest.webmanifest', ManifestController::class)
        ->defaults('surface', 'admin')->name('pwa.admin.manifest');
    Route::get($panelApp.'/sw.js', ServiceWorkerController::class)
        ->defaults('surface', 'admin')->name('pwa.admin.sw');

    // Genel site yüzeyi (kök kapsam).
    Route::get('manifest.webmanifest', ManifestController::class)
        ->defaults('surface', 'site')->name('pwa.site.manifest');
    Route::get('sw.js', ServiceWorkerController::class)
        ->defaults('surface', 'site')->name('pwa.site.sw');
    Route::get('pwa/site/offline', OfflinePageController::class)
        ->defaults('surface', 'site')->name('pwa.site.offline');

    // Ortak: yönetim yüzeyinin çevrimdışı sayfası ve Android TWA doğrulaması.
    Route::get('pwa/offline', OfflinePageController::class)->name('pwa.offline');
    Route::get('.well-known/assetlinks.json', AssetLinksController::class)->name('pwa.assetlinks');

    // İkonlar: tembel üretim olduğu için istek sınırı vardır; ad ve sürüm kalıpla sınırlanır.
    Route::middleware('throttle:'.config('pwa.throttle_per_minute').',1')->group(function (): void {
        Route::get('pwa/icons/{version}/{name}', [IconController::class, 'versioned'])
            ->where(['version' => '[a-f0-9]{12}', 'name' => '[a-z0-9.-]+'])->name('pwa.icon');
        Route::get('pwa/splash/{version}/{width}x{height}.png', [IconController::class, 'splash'])
            ->where(['version' => '[a-f0-9]{12}', 'width' => '\d{3,4}', 'height' => '\d{3,4}'])->name('pwa.splash');

        Route::get('favicon.ico', [IconController::class, 'root'])->defaults('name', 'favicon.ico')->name('pwa.favicon');
        Route::get('apple-touch-icon.png', [IconController::class, 'root'])->defaults('name', 'apple-touch-icon.png')->name('pwa.apple-touch-icon');
        Route::get('apple-touch-icon-precomposed.png', [IconController::class, 'root'])->defaults('name', 'apple-touch-icon.png');
    });
});
