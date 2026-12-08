<?php

namespace App\Services\Monitoring\Rollup;

use App\Enums\Monitoring\ProbeOutcome;
use App\Enums\Monitoring\RollupGranularity;
use App\Enums\Monitoring\UptimePeriod;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\ProbeResult;
use App\Models\Monitoring\Rollup;
use App\Services\Monitoring\Core\ThresholdsResolver;
use App\Services\Monitoring\Core\UptimeCalculator;
use App\Support\Monitoring\UptimeCounts;
use App\Support\Monitoring\UptimeReport;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Bir izleyicinin dönem uptime'ı: sayıları özetlerden (günlük + saatlik) ve henüz özetlenmemiş kısımları
 * ham sonuçlardan toplar, `UptimeCalculator` ile yüzdeye çevirir. Özetler hiç yoksa tüm dönem ham veriden okunur.
 */
class UptimeReader
{
    public function __construct(
        private readonly UptimeCalculator $calculator,
        private readonly ThresholdsResolver $thresholds,
    ) {}

    public function forMonitor(InstallationMonitor $monitor, UptimePeriod $period, ?CarbonInterface $now = null): UptimeReport
    {
        [$from, $to] = $period->range($now ?? now());

        return $this->between($monitor, $from, $to);
    }

    public function between(InstallationMonitor $monitor, CarbonImmutable $from, CarbonImmutable $to): UptimeReport
    {
        $thresholds = $this->thresholds->for($monitor);
        $expected = intdiv($to->getTimestamp() - $from->getTimestamp(), $thresholds->probeIntervalSeconds);

        return $this->calculator->calculate(
            $this->counts($monitor, $this->appTimezone($from), $this->appTimezone($to)),
            $expected,
            $thresholds->degradedCountsAsDowntime,
        );
    }

    /** `[from, to)` aralığının sayıları. */
    public function counts(InstallationMonitor $monitor, CarbonImmutable $from, CarbonImmutable $to): UptimeCounts
    {
        $latestRolled = Rollup::query()
            ->where('monitor_id', $monitor->getKey())
            ->where('granularity', RollupGranularity::Hour)
            ->max('bucket_start');

        $firstFull = $from->equalTo($from->startOfHour()) ? $from : $from->startOfHour()->addHour();
        $lastFull = $latestRolled === null
            ? $firstFull
            : CarbonImmutable::parse($latestRolled, config('app.timezone'))->addHour();
        $lastFull = $lastFull->greaterThan($to->startOfHour()) ? $to->startOfHour() : $lastFull;

        if ($lastFull->lessThanOrEqualTo($firstFull)) {
            return $this->rawCounts($monitor, $from, $to);
        }

        return $this->rawCounts($monitor, $from, $firstFull)
            ->plus($this->rolledCounts($monitor, $firstFull, $lastFull))
            ->plus($this->rawCounts($monitor, $lastFull, $to));
    }

    /** Tam saatlerden oluşan `[from, to)` aralığı: ortadaki tam günler günlük, kenarlar saatlik özetten. */
    private function rolledCounts(InstallationMonitor $monitor, CarbonImmutable $from, CarbonImmutable $to): UptimeCounts
    {
        $firstDay = $from->equalTo($from->startOfDay()) ? $from : $from->startOfDay()->addDay();
        $lastDay = $this->lastRolledDayEnd($to, $firstDay);

        if ($lastDay->lessThanOrEqualTo($firstDay)) {
            return $this->sumRollups($monitor, RollupGranularity::Hour, $from, $to);
        }

        return $this->sumRollups($monitor, RollupGranularity::Hour, $from, $firstDay)
            ->plus($this->sumRollups($monitor, RollupGranularity::Day, $firstDay, $lastDay))
            ->plus($this->sumRollups($monitor, RollupGranularity::Hour, $lastDay, $to));
    }

    /**
     * Günlük özetin güvenle kullanılabileceği son sınır: günlük özet yalnız gün bittikten sonra üretildiği için
     * (tüm izleyiciler için) en son günlük dilimin bitişini, ayrıca `$to`'nun gün başını aşmaz.
     */
    private function lastRolledDayEnd(CarbonImmutable $to, CarbonImmutable $firstDay): CarbonImmutable
    {
        $latestDay = Rollup::query()->where('granularity', RollupGranularity::Day)->max('bucket_start');
        $rolledEnd = $latestDay === null
            ? $firstDay
            : CarbonImmutable::parse($latestDay, config('app.timezone'))->addDay();

        return $rolledEnd->lessThan($to->startOfDay()) ? $rolledEnd : $to->startOfDay();
    }

    private function sumRollups(InstallationMonitor $monitor, RollupGranularity $granularity, CarbonImmutable $from, CarbonImmutable $to): UptimeCounts
    {
        if ($to->lessThanOrEqualTo($from)) {
            return new UptimeCounts;
        }

        $sums = Rollup::query()
            ->where('monitor_id', $monitor->getKey())
            ->where('granularity', $granularity)
            ->where('bucket_start', '>=', $from)
            ->where('bucket_start', '<', $to)
            ->toBase()
            ->selectRaw('SUM(ok_count) AS ok, SUM(slow_count) AS slow, SUM(failed_count) AS failed, SUM(maintenance_count) AS maintenance')
            ->first();

        return new UptimeCounts(
            (int) ($sums->ok ?? 0),
            (int) ($sums->slow ?? 0),
            (int) ($sums->failed ?? 0),
            (int) ($sums->maintenance ?? 0),
        );
    }

    private function rawCounts(InstallationMonitor $monitor, CarbonImmutable $from, CarbonImmutable $to): UptimeCounts
    {
        if ($to->lessThanOrEqualTo($from)) {
            return new UptimeCounts;
        }

        $rows = ProbeResult::query()
            ->where('monitor_id', $monitor->getKey())
            ->where('checked_at', '>=', $from)
            ->where('checked_at', '<', $to)
            ->groupBy('outcome', 'in_maintenance')
            ->toBase()
            ->selectRaw('outcome, in_maintenance, COUNT(*) AS total')
            ->get();

        $ok = $slow = $failed = $maintenance = 0;

        foreach ($rows as $row) {
            $total = (int) $row->total;

            if ($row->in_maintenance) {
                $maintenance += $total;
            } elseif ($row->outcome === ProbeOutcome::Ok->value) {
                $ok += $total;
            } elseif ($row->outcome === ProbeOutcome::Slow->value) {
                $slow += $total;
            } else {
                $failed += $total;
            }
        }

        return new UptimeCounts($ok, $slow, $failed, $maintenance);
    }

    private function appTimezone(CarbonImmutable $moment): CarbonImmutable
    {
        return $moment->setTimezone(config('app.timezone'));
    }
}
