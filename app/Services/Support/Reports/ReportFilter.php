<?php

namespace App\Services\Support\Reports;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/** Rapor kapsamı: kapsayıcı tarih aralığı (uygulama saat diliminde gün sınırları) ve isteğe bağlı kuyruk. */
final readonly class ReportFilter
{
    /** En uzun aralık (gün); daha uzunu sorguyu şişirmesin diye kırpılır. */
    public const MAX_DAYS = 366;

    public CarbonImmutable $from;

    public CarbonImmutable $until;

    public function __construct(CarbonInterface $from, CarbonInterface $until, public ?int $queueId = null)
    {
        $start = CarbonImmutable::instance($from)->startOfDay();
        $end = CarbonImmutable::instance($until)->endOfDay();

        if ($end->lt($start)) {
            [$start, $end] = [$end->startOfDay(), $start->endOfDay()];
        }

        $this->from = $start;
        $this->until = $end->gt($start->addDays(self::MAX_DAYS)->endOfDay()) ? $start->addDays(self::MAX_DAYS)->endOfDay() : $end;
    }

    /** Son N günü (bugün dahil) kapsar. */
    public static function lastDays(int $days, ?int $queueId = null): self
    {
        return new self(now()->subDays(max(1, $days) - 1), now(), $queueId);
    }

    /** @return list<CarbonImmutable> Aralıktaki her günün başlangıcı */
    public function days(): array
    {
        $days = [];

        for ($day = $this->from; $day->lte($this->until); $day = $day->addDay()) {
            $days[] = $day;
        }

        return $days;
    }
}
