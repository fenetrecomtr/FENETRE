<?php

namespace App\Services\Ops\Health;

use Illuminate\Support\Facades\Cache;

/**
 * Zamanlayıcının yaşadığının kanıtı: `ops:health --scheduled` her tetiklendiğinde zaman damgası yazar.
 * Elle çalıştırılan denetimler damga yazmaz; aksi halde ölü zamanlayıcı gizlenirdi.
 */
final class SchedulerHeartbeat
{
    private const KEY = 'ops:scheduler:last_run';

    /** Damga, beklenen en uzun aralığın çok üstünde yaşar; yokluğu "hiç çalışmadı" demektir. */
    private const TTL_DAYS = 7;

    public function beat(): void
    {
        Cache::put(self::KEY, now()->getTimestamp(), now()->addDays(self::TTL_DAYS));
    }

    /** Son nabız zamanı (unix); hiç yoksa null. */
    public function lastBeat(): ?int
    {
        $value = Cache::get(self::KEY);

        return is_int($value) ? $value : null;
    }
}
