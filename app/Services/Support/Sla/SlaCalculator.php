<?php

namespace App\Services\Support\Sla;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Saf SLA hesapları: vade, kalan süre ve duraklatma kayması. Politika `use_business_hours` ise iş saatleri,
 * değilse takvim dakikası kullanılır.
 */
class SlaCalculator
{
    public function __construct(private readonly BusinessHoursProvider $hours) {}

    /** Başlangıçtan `$minutes` dakika sonraki vade. */
    public function dueAt(CarbonInterface $start, int $minutes, bool $businessHours): CarbonImmutable
    {
        return $businessHours
            ? $this->hours->current()->addMinutes($start, $minutes)
            : CarbonImmutable::instance($start)->addMinutes($minutes);
    }

    /** İki an arasında geçen (iş veya takvim) dakika; ters aralık 0. */
    public function elapsedMinutes(CarbonInterface $from, CarbonInterface $to, bool $businessHours): int
    {
        if ($to->getTimestamp() <= $from->getTimestamp()) {
            return 0;
        }

        return $businessHours
            ? $this->hours->current()->minutesBetween($from, $to)
            : intdiv($to->getTimestamp() - $from->getTimestamp(), 60);
    }

    /** Vadeye kalan dakika (vade geçmişse 0). */
    public function remainingMinutes(CarbonInterface $now, CarbonInterface $due, bool $businessHours): int
    {
        return $this->elapsedMinutes($now, $due, $businessHours);
    }

    /**
     * Duraklatma bitince vadeyi öteler: duraklatma süresince geçen dakika kadar uzar.
     * İş saati politikasında yalnız iş dakikaları sayılır (mesai dışı duraklama vadeyi uzatmaz).
     */
    public function shiftDueAfterPause(CarbonInterface $due, CarbonInterface $pausedAt, CarbonInterface $resumedAt, bool $businessHours): CarbonImmutable
    {
        $paused = $this->elapsedMinutes($pausedAt, $resumedAt, $businessHours);

        return $paused === 0 ? CarbonImmutable::instance($due) : $this->dueAt($due, $paused, $businessHours);
    }

    /** Uyarı eşiği: kalan süre, hedefin `(100 - uyarı yüzdesi)` kadarına indi mi? */
    public function isWarningDue(CarbonInterface $now, CarbonInterface $due, int $targetMinutes, int $warningPercent, bool $businessHours): bool
    {
        $threshold = intdiv($targetMinutes * (100 - $warningPercent), 100);

        return $this->remainingMinutes($now, $due, $businessHours) <= $threshold;
    }
}
