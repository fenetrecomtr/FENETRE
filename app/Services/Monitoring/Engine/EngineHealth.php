<?php

namespace App\Services\Monitoring\Engine;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * İzleme motorunun nabzı: zamanlayıcı her dakika `beat()` çağırır. Nabız `TOLERANCE_SECONDS`'tan uzun süre
 * gelmemişse motor durmuş sayılır ve bayatlık hesaplanmaz; aksi halde kendi kesintimiz yüzünden tüm kurulumlar
 * bayat görünürdü. Hiç nabız atılmamışsa (ilk kurulum) yargılanacak bir şey yoktur, motor sağlıklı sayılır.
 *
 * İşçi nabzı: denetim işlerini yazan komut `markDispatched()`, işi başlatan kuyruk işçisi `markWorkerActive()`
 * çağırır. Gönderim, işçinin son etkinliğinden `worker_stall_seconds` fazla ileridedeyse işçi durmuş sayılır;
 * zamanlayıcı sağlam görünse de bayatlık hesabı bu durumda da yapılmaz (toplu bayat/olay fırtınası olmaz).
 */
class EngineHealth
{
    public const CACHE_KEY = 'monitoring:engine:heartbeat';

    public const TOLERANCE_SECONDS = 120;

    public const DISPATCH_KEY = 'monitoring:engine:last-dispatch';

    public const WORKER_KEY = 'monitoring:engine:last-worker';

    public function beat(?CarbonImmutable $at = null): void
    {
        Cache::forever(self::CACHE_KEY, ($at ?? CarbonImmutable::now())->getTimestamp());
    }

    public function lastBeatAt(): ?CarbonImmutable
    {
        $timestamp = Cache::get(self::CACHE_KEY);

        return $timestamp === null ? null : CarbonImmutable::createFromTimestamp((int) $timestamp);
    }

    /** Zamanlayıcı ve kuyruk işçisi birlikte sağlıklı mı? */
    public function isHealthy(?CarbonImmutable $now = null): bool
    {
        return $this->schedulerHealthy($now) && $this->workerHealthy();
    }

    public function schedulerHealthy(?CarbonImmutable $now = null): bool
    {
        $last = $this->lastBeatAt();

        return $last === null || ($now ?? CarbonImmutable::now())->getTimestamp() - $last->getTimestamp() <= self::TOLERANCE_SECONDS;
    }

    /** Denetim işleri gönderildi: işçi nabzı bu andan itibaren beklenir. */
    public function markDispatched(?CarbonImmutable $at = null): void
    {
        Cache::forever(self::DISPATCH_KEY, ($at ?? CarbonImmutable::now())->getTimestamp());
    }

    /** Kuyruk işçisi bir denetim işi aldı. */
    public function markWorkerActive(?CarbonImmutable $at = null): void
    {
        Cache::forever(self::WORKER_KEY, ($at ?? CarbonImmutable::now())->getTimestamp());
    }

    /** İşçi, son gönderilen işleri `worker_stall_seconds` içinde almış mı? Hiç iş gönderilmediyse sağlıklıdır. */
    public function workerHealthy(): bool
    {
        $dispatched = Cache::get(self::DISPATCH_KEY);

        if ($dispatched === null) {
            return true;
        }

        $worked = (int) Cache::get(self::WORKER_KEY, 0);

        return (int) $dispatched - $worked <= (int) config('monitoring.worker_stall_seconds', 180);
    }

    /** Durma nedeni: bildirim metni için `scheduler` ya da `worker`; sağlıklıysa null. */
    public function stoppedCause(?CarbonImmutable $now = null): ?string
    {
        return match (true) {
            ! $this->schedulerHealthy($now) => 'scheduler',
            ! $this->workerHealthy() => 'worker',
            default => null,
        };
    }
}
