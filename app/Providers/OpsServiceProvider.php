<?php

namespace App\Providers;

use App\Http\Middleware\RequestId;
use App\Services\Ops\Health\ErrorRateCounter;
use App\Support\Ops\CspNonce;
use Carbon\CarbonInterval;
use Illuminate\Contracts\Http\Kernel as KernelContract;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

/**
 * Operasyon: sağlık kontrolü, yedek ve dağıtım servis bağları; günlük bağlamı ve yavaşlık ölçümü.
 *
 * Bu sınıf ortak bir kayıt noktasıdır: ilgili alanın görevi servis bağlarını `register()`, oran sınırlayıcı ve
 * dinleyicilerini `boot()` içine ekler. Böylece `AppServiceProvider` ve `bootstrap/app.php` ortak dosya olarak kalır.
 */
class OpsServiceProvider extends ServiceProvider
{
    /** Servis bağlarını kaydeder. */
    public function register(): void
    {
        //
    }

    /** Dinleyici, oran sınırlayıcı ve ara katman kayıtlarını başlatır. */
    public function boot(): void
    {
        $this->logSlowQueries();
        $this->logSlowRequests();
        $this->countErrors();
        $this->startCspNonce();
    }

    /** Önbelleksiz herkese açık sayfalar için rota eşleşince istek başına CSP nonce'u üretir (bkz. `CspNonce`). */
    private function startCspNonce(): void
    {
        Event::listen(RouteMatched::class, function (RouteMatched $event): void {
            CspNonce::begin($event->request, $event->route);
        });
    }

    /** Hata düzeyindeki her günlük kaydını dakikalık sayaca işler (`error_rate` sağlık denetimi bunu okur). */
    private function countErrors(): void
    {
        Event::listen(MessageLogged::class, function (MessageLogged $event): void {
            if (in_array($event->level, ['error', 'critical', 'alert', 'emergency'], true)) {
                app(ErrorRateCounter::class)->record();
            }
        });
    }

    /**
     * Eşiği aşan sorguları `slow` kanalına yazar. Bağlanan değerler (kişisel veri olabilir) yazılmaz; yalnız
     * yer tutuculu SQL, süre ve bağlantı adı kaydedilir.
     */
    private function logSlowQueries(): void
    {
        $threshold = (int) config('ops.logging.slow_query_ms');

        if ($threshold <= 0) {
            return;
        }

        DB::listen(function (QueryExecuted $query) use ($threshold): void {
            if ($query->time >= $threshold) {
                Log::channel('slow')->warning('Yavaş sorgu', [
                    'sql' => $query->sql,
                    'duration_ms' => round($query->time, 1),
                    'connection' => $query->connectionName,
                ]);
            }
        });
    }

    /** Eşiği aşan HTTP isteklerini `slow` kanalına yazar (yol ve yöntem; sorgu dizesi ve gövde yazılmaz). */
    private function logSlowRequests(): void
    {
        $threshold = (int) config('ops.logging.slow_request_ms');
        $kernel = $this->app->make(KernelContract::class);

        if ($threshold <= 0) {
            return;
        }

        $kernel->whenRequestLifecycleIsLongerThan(
            CarbonInterval::milliseconds($threshold),
            function ($startedAt, Request $request, $response) use ($threshold): void {
                Log::channel('slow')->warning('Yavaş istek', [
                    'method' => $request->method(),
                    'path' => $request->path(),
                    'status' => $response->getStatusCode(),
                    'threshold_ms' => $threshold,
                    'request_id' => $request->headers->get(RequestId::HEADER),
                ]);
            },
        );
    }
}
