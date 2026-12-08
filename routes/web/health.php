<?php

use App\Services\Ops\Health\Http\HealthController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/*
|--------------------------------------------------------------------------
| Sağlık uçları (`/health`, `/health/detailed`)
|--------------------------------------------------------------------------
| `/health` oturumsuz ve çerezsizdir: yalnız canlılık söyler, hiçbir ayrıntı vermez. `/health/detailed` imzalı
| bağlantı veya `system_health.view` izinli panel oturumu ister (oturum bu yüzden açık kalır); yetkisiz istek 404 alır.
| Laravel'in yerleşik `/up` ucu değişmeden kalır.
*/

Route::get('/health', [HealthController::class, 'liveness'])
    ->name('ops.health')
    ->middleware('throttle:60,1')
    ->withoutMiddleware([EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class]);

Route::get('/health/detailed', [HealthController::class, 'detailed'])
    ->name('ops.health.detailed')
    ->middleware('throttle:30,1');
