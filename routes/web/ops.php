<?php

use App\Http\Controllers\Ops\CspReportController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/*
|--------------------------------------------------------------------------
| Operasyon uçları: İçerik Güvenliği Politikası rapor alıcısı
|--------------------------------------------------------------------------
| Tarayıcı raporları oturumsuz, çerezsiz ve CSRF'siz gelir; uç hız sınırlıdır ve gövdesiz 204 döner.
*/

Route::post('/csp-report', CspReportController::class)
    ->name('ops.csp-report')
    ->middleware('throttle:30,1')
    ->withoutMiddleware([EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class]);
