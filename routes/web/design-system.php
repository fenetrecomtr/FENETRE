<?php

use App\Http\Controllers\DesignSystem\ComponentCatalogController;
use App\Http\Controllers\DesignSystem\PreviewController;
use App\Http\Controllers\DesignSystem\StyleguideController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/*
|--------------------------------------------------------------------------
| Tasarım sistemi stil rehberi (`/_design`): örnek sayfaları, bileşen sayfaları, kurallar ve section önizlemeleri
|--------------------------------------------------------------------------
| Yalnız hata ayıklama açıkken ya da yerel ortamda kayıtlıdır; üretimde bu uçlar hiç tanımlanmaz ve 404 verir.
| Sayfalar oturumsuz ve çerezsizdir, yanıtlar `X-Robots-Tag: noindex` taşır. Dil `?lang=` ile seçilir.
*/

if (! config('app.debug') && ! app()->isLocal()) {
    return;
}

Route::withoutMiddleware([
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    ShareErrorsFromSession::class,
    PreventRequestForgery::class,
])->prefix('_design')->group(function (): void {
    Route::get('/', StyleguideController::class)->name('design-system.index');
    Route::get('/components', [ComponentCatalogController::class, 'index'])->name('design-system.components');
    Route::get('/components/{family}', [ComponentCatalogController::class, 'show'])->name('design-system.component');
    Route::get('/guidelines', [ComponentCatalogController::class, 'guidelines'])->name('design-system.guidelines');
    Route::get('/manifest.json', [ComponentCatalogController::class, 'manifest'])->name('design-system.manifest');
    Route::get('/preview/{section}', [PreviewController::class, 'section'])->name('design-system.preview');
    Route::get('/media/{name}.svg', [PreviewController::class, 'media'])->name('design-system.media');
    Route::get('/fixtures/long-words', [PreviewController::class, 'longWords'])->name('design-system.long-words');
    Route::get('/{page}', StyleguideController::class)->name('design-system.show');
});
