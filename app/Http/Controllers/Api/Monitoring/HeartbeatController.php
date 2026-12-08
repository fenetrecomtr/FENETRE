<?php

namespace App\Http\Controllers\Api\Monitoring;

use App\Http\Controllers\Controller;
use App\Services\Monitoring\Engine\EngineWatchdog;
use App\Services\Monitoring\Passive\HeartbeatService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * İsteğe bağlı heartbeat ucu (varsayılan kapalı): müşterinin kendi cron'u token'lı adrese "yaşıyorum" der.
 * Bilinmeyen token ile geçerli olmayan istek ayırt edilemez: ikisi de 404 döner, token varlığı sızmaz.
 */
class HeartbeatController extends Controller
{
    /** Gövde üst sınırı (bayt). */
    private const MAX_BODY_BYTES = 2048;

    public function __invoke(Request $request, HeartbeatService $heartbeats, EngineWatchdog $watchdog, string $token): Response
    {
        abort_if(strlen($request->getContent()) > self::MAX_BODY_BYTES, 413);

        // Üretilen anahtarlar 48 harf-rakamdır; başka biçim veritabanına hiç sorulmadan aynı 404'ü alır.
        abort_unless(preg_match('/^[A-Za-z0-9]{32,64}$/', $token) === 1, 404);

        // Ölü adam anahtarı: zamanlayıcı durmuşsa bu uç, motorun durduğunu bağımsız olarak duyurur.
        $watchdog->check();

        $version = $request->input('version');

        // İsteğe bağlı `status`: `ok` ya da `fail` (başka değer yok sayılır, sinyal yine "yaşıyorum" sayılır).
        $status = $request->input('status');
        $healthy = match (is_string($status) ? strtolower($status) : null) {
            'ok' => true,
            'fail' => false,
            default => null,
        };

        abort_unless($heartbeats->ping($token, is_string($version) ? $version : null, $healthy), 404);

        return response()->noContent();
    }
}
