<?php

use App\Http\Controllers\Api\Monitoring\HeartbeatController;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

/*
| İzleme: dış dünyaya açılan tek uç isteğe bağlı heartbeat'tir ve varsayılan olarak KAPALIDIR
| (`MONITORING_HEARTBEAT_ENABLED`). "Şimdi kontrol et" yalnızca panel içi servis olarak vardır; dış API yoktur.
*/
if (config('monitoring.heartbeat.enabled')) {
    // Token başına dakikada 6 çağrı; ayrıca token tahminini sınırlamak için IP başına genel sınır.
    RateLimiter::for('monitoring-heartbeat', fn (Request $request): array => [
        Limit::perMinute(6)->by('token:'.$request->route('token')),
        Limit::perMinute(60)->by('ip:'.$request->ip()),
    ]);

    Route::match(['get', 'post'], '/'.trim((string) config('monitoring.heartbeat.prefix'), '/').'/heartbeat/{token}', HeartbeatController::class)
        ->middleware('throttle:monitoring-heartbeat')
        ->name('monitoring.heartbeat');
}
