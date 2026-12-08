<?php

namespace App\Services\Monitoring\Core;

use App\Support\Monitoring\SlaReport;
use App\Support\Monitoring\TimeInterval;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Olay tabanlı SLA: `1 - (onaylı kapalı süre - bakım kesişimi) / (dönem - bakım)`.
 *
 * Girdi, dönemle kesilmiş kesinti ve bakım aralıklarıdır; kesintilerden bakımla çakışan kısım düşülür.
 * Yüzde ve izin verilen kesinti `brick/math` ile hesaplanır (yüzde 3 ondalığa aşağı yuvarlanır).
 */
class SlaCalculator
{
    /**
     * @param  list<TimeInterval>  $downtime  Onaylı kapalı aralıkları
     * @param  list<TimeInterval>  $maintenance  Bakım aralıkları
     * @param  string  $target  Hedef yüzde, ondalık metin (ör. "99.900")
     */
    public function calculate(TimeInterval $period, array $downtime, array $maintenance, string $target): SlaReport
    {
        $downtime = TimeInterval::merge($this->clamp($downtime, $period));
        $maintenance = TimeInterval::merge($this->clamp($maintenance, $period));

        $maintenanceSeconds = array_sum(array_map(fn (TimeInterval $interval): int => $interval->seconds(), $maintenance));
        $downSeconds = array_sum(array_map(fn (TimeInterval $interval): int => $interval->seconds(), $downtime))
            - TimeInterval::overlapSeconds($downtime, $maintenance);

        $effective = $period->seconds() - $maintenanceSeconds;

        if ($effective <= 0) {
            return new SlaReport($target, null, $period->seconds(), $maintenanceSeconds, $downSeconds, 0, 0, true);
        }

        $achieved = BigDecimal::of($effective - $downSeconds)
            ->multipliedBy(100)
            ->dividedBy($effective, 3, RoundingMode::Down);

        $allowed = BigDecimal::of($effective)
            ->multipliedBy(BigDecimal::of(100)->minus($target))
            ->dividedBy(100, 0, RoundingMode::Down)
            ->toInt();

        return new SlaReport(
            target: $target,
            achieved: (string) $achieved,
            periodSeconds: $period->seconds(),
            maintenanceSeconds: $maintenanceSeconds,
            downtimeSeconds: $downSeconds,
            allowedDowntimeSeconds: $allowed,
            remainingBudgetSeconds: $allowed - $downSeconds,
            met: $downSeconds <= $allowed,
        );
    }

    /**
     * @param  list<TimeInterval>  $intervals
     * @return list<TimeInterval>
     */
    private function clamp(array $intervals, TimeInterval $period): array
    {
        $clamped = [];

        foreach ($intervals as $interval) {
            $inside = $interval->clampedTo($period);

            if ($inside !== null) {
                $clamped[] = $inside;
            }
        }

        return $clamped;
    }
}
