<?php

use App\Http\Controllers\Seo\TextFileController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/*
|--------------------------------------------------------------------------
| Arama motoru ve GEO metin dosyaları
|--------------------------------------------------------------------------
| robots.txt, llms.txt, llms-full.txt, humans.txt, security.txt, ads.txt ve panelden eklenen özel .txt
| dosyaları. İçerik veritabanından gelir; oturum ve çerez üretilmez (CDN ve tarayıcı önbelleğine uygun).
*/

Route::withoutMiddleware([
    StartSession::class,
    ShareErrorsFromSession::class,
    PreventRequestForgery::class,
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
])->group(function (): void {
    // Kimliksiz uçlar: tarayıcılar sık çeker, bu yüzden istek sınırı vardır (bilinmeyen yollar önbellekten elenir).
    Route::middleware('throttle:'.config('seo.throttle_per_minute').',1')->group(function (): void {
        Route::get('/security.txt', [TextFileController::class, 'securityRedirect']);

        // Yalnızca .txt uzantılı ve güvenli karakterli yollar; kayıt yoksa 404. En sona kayıtlı genel desen.
        Route::get('/{path}', [TextFileController::class, 'show'])
            ->where('path', '[A-Za-z0-9._\-/]*[A-Za-z0-9_\-]\.txt')
            ->name('seo.text-file');
    });
});
