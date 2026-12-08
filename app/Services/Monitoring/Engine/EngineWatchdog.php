<?php

namespace App\Services\Monitoring\Engine;

use App\Events\Monitoring\MonitoringEngineStopped;
use Illuminate\Support\Facades\Cache;

/**
 * Ölü adam anahtarı: motorun durduğunu bildirir. Zamanlayıcının kendisi durduysa `monitoring:evaluate` da
 * çalışmaz; bu yüzden denetim bağımsız tetikleyicilerden de yapılır (heartbeat ucu ve canlı panel her çağrıda
 * `check()` çağırır, en çok dakikada bir gerçek denetim yapılır). Durma bir kez duyurulur; toparlanınca bayrak temizlenir.
 */
class EngineWatchdog
{
    public const STOPPED_FLAG = 'monitoring:engine:stopped-announced';

    private const CHECK_THROTTLE = 'monitoring:engine:watchdog-throttle';

    public function __construct(private readonly EngineHealth $engine) {}

    /** @return bool Bu çağrıda yeni bir "motor durdu" duyurusu yapıldı mı? */
    public function check(bool $force = false): bool
    {
        if (! $force && ! Cache::add(self::CHECK_THROTTLE, true, now()->addSeconds(60))) {
            return false;
        }

        $cause = $this->engine->stoppedCause();

        if ($cause === null) {
            Cache::forget(self::STOPPED_FLAG);

            return false;
        }

        if (! Cache::add(self::STOPPED_FLAG, true, now()->addHours(6))) {
            return false;
        }

        MonitoringEngineStopped::dispatch($this->engine->lastBeatAt(), $cause);

        return true;
    }
}
