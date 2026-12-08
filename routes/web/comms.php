<?php

use App\Http\Controllers\Comms\ContactPreferenceController;
use App\Services\Comms\Preferences\UnsubscribeLinkSigner;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/*
|--------------------------------------------------------------------------
| E-posta tercihleri ve abonelikten çıkış (`/preferences`)
|--------------------------------------------------------------------------
| Oturumsuz ve çerezsizdir; yetki, e-postadaki imzalı bağlantının kendisidir (imza bozulursa 403). CSRF jetonu yerine imza
| korur: posta istemcilerinin tek tıkla çıkış isteği (RFC 8058) oturum taşıyamaz. Yollar İngilizce ve dil-nötrdür.
*/

Route::withoutMiddleware([
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    ShareErrorsFromSession::class,
    PreventRequestForgery::class,
])->middleware(['signed', 'throttle:comms-preferences'])->prefix('preferences')->group(function (): void {
    Route::get('{token}', [ContactPreferenceController::class, 'show'])->name(UnsubscribeLinkSigner::ROUTE_PAGE);
    Route::post('{token}', [ContactPreferenceController::class, 'update']);

    Route::get('{token}/unsubscribe', [ContactPreferenceController::class, 'oneClickPage'])->name(UnsubscribeLinkSigner::ROUTE_ONE_CLICK);
    Route::post('{token}/unsubscribe', [ContactPreferenceController::class, 'oneClick']);
});
