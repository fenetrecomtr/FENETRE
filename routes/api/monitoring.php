<?php

use App\Http\Controllers\Api\Monitoring\HeartbeatController;
use Illuminate\Support\Facades\Route;

/*
| İzleme: dış dünyaya açılan tek uç isteğe bağlı heartbeat'tir ve varsayılan olarak KAPALIDIR
| (`MONITORING_HEARTBEAT_ENABLED`). "Şimdi kontrol et" yalnızca panel içi servis olarak vardır; dış API yoktur.
*/
if (config('monitoring.heartbeat.enabled')) {
    Route::match(['get', 'post'], '/'.trim((string) config('monitoring.heartbeat.prefix'), '/').'/heartbeat/{token}', HeartbeatController::class)
        ->middleware('throttle:monitoring-heartbeat')
        ->name('monitoring.heartbeat');
}
