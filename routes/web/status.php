<?php

use App\Http\Controllers\Status\StatusFeedController;
use App\Http\Controllers\Status\StatusPageController;
use App\Http\Controllers\Status\StatusSubscriptionController;
use App\Services\Monitoring\Status\Http\EnsureStatusEnabled;
use App\Services\Monitoring\Status\Http\ResolveStatusLocale;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/*
|--------------------------------------------------------------------------
| Halka açık durum sayfası (`/status`)
|--------------------------------------------------------------------------
| Yollar İngilizce ve dil-nötrdür; dil `?lang=` / `Accept-Language` ile seçilir. Sayfa oturumsuz ve çerezsizdir
| (paylaşımlı önbelleğe/CDN'e uygun); form gönderimi CSRF jetonu yerine tuzak alan, hız sınırı ve çift onayla korunur,
| onay/çıkış bağlantıları imzalıdır. Sayfa ayarlardan kapalıyken (varsayılan) tüm uçlar 404 verir.
*/

Route::withoutMiddleware([
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    ShareErrorsFromSession::class,
    PreventRequestForgery::class,
])->middleware([EnsureStatusEnabled::class, ResolveStatusLocale::class])->prefix('status')->group(function (): void {
    Route::middleware('throttle:status-page')->group(function (): void {
        Route::get('/', [StatusPageController::class, 'show'])->name('status.show');
        Route::get('incidents/{incident}', [StatusPageController::class, 'incident'])->where('incident', '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}')->name('status.incident');
        Route::get('summary.json', [StatusFeedController::class, 'summary'])->name('status.summary');
        Route::get('feed.atom', [StatusFeedController::class, 'atom'])->name('status.feed.atom');
        Route::get('feed.rss', [StatusFeedController::class, 'rss'])->name('status.feed.rss');
        Route::get('subscriptions/received', [StatusPageController::class, 'received'])->name('status.subscription.received');
    });

    Route::post('subscriptions', [StatusSubscriptionController::class, 'store'])
        ->middleware('throttle:status-subscribe')
        ->name('status.subscription.store');

    // İmzalı bağlantılar: GET onay düğmesi sayfasını gösterir, POST değişikliği yapar.
    Route::middleware(['signed', 'throttle:status-page'])->prefix('subscriptions/{subscriber}')->group(function (): void {
        Route::get('confirm', [StatusSubscriptionController::class, 'confirmation'])->name('status.subscription.confirm');
        Route::post('confirm', [StatusSubscriptionController::class, 'confirm']);
        Route::get('unsubscribe', [StatusSubscriptionController::class, 'cancellation'])->name('status.subscription.unsubscribe');
        Route::post('unsubscribe', [StatusSubscriptionController::class, 'unsubscribe']);
    });
});
