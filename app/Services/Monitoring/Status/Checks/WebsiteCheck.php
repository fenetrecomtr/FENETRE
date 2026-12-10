<?php

namespace App\Services\Monitoring\Status\Checks;

use App\Enums\Monitoring\HealthState;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/** Web sitesi: veritabanı ve önbellek çalışıyor, kuyruk birikmemiş mi? */
final class WebsiteCheck implements ComponentCheck
{
    /** En eski bekleyen işin "birikme" sayılacağı yaş (saniye). */
    private const QUEUE_LAG_SECONDS = 600;

    public function evaluate(): HealthState
    {
        try {
            DB::select('select 1');

            $probe = 'status:check:'.Str::random(8);
            Cache::put($probe, true, 10);

            if (Cache::pull($probe) !== true) {
                return HealthState::Down;
            }
        } catch (Throwable) {
            return HealthState::Down;
        }

        return $this->queueLagged() ? HealthState::Degraded : HealthState::Up;
    }

    /** Veritabanı kuyruğunda uzun süredir bekleyen iş var mı? Kuyruk tablosu yoksa (başka sürücü) sorun sayılmaz. */
    private function queueLagged(): bool
    {
        if (config('queue.default') !== 'database') {
            return false;
        }

        try {
            $oldest = DB::table((string) config('queue.connections.database.table', 'jobs'))->min('available_at');
        } catch (Throwable) {
            return false;
        }

        return $oldest !== null && now()->getTimestamp() - (int) $oldest > self::QUEUE_LAG_SECONDS;
    }
}
