<?php

namespace App\Services\Monitoring\Retention;

use App\Enums\Monitoring\RollupGranularity;
use App\Models\Monitoring\ProbeResult;
use App\Models\Monitoring\Rollup;
use App\Models\Monitoring\StateChange;
use App\Services\Monitoring\Rollup\RollupService;
use App\Settings\MonitoringSettings;
use App\Support\Monitoring\PruneReport;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Saklama süresi dolan izleme verisini temizler. Sıra değişmez: bir veri, ondan türeyen özet yazılmadan
 * ASLA silinmez.
 *
 *  1. süresi dolan ham sonuçların saatleri özetlenir -> ham sonuçlar silinir;
 *  2. süresi dolan saatlik özetlerin günleri özetlenir -> saatlik özetler silinir;
 *  3. süresi dolan günlük özetler ve durum değişimleri silinir.
 *
 * Olaylar, güncellemeleri ve bakım pencereleri süresiz saklanır. `dryRun` hiçbir şey yazmaz ya da silmez,
 * yalnızca ne olacağını sayar.
 */
class RetentionPruner
{
    /** Tek silme sorgusunda en çok satır (uzun kilitleri önler). */
    private const DELETE_CHUNK = 5000;

    public function __construct(
        private readonly MonitoringSettings $settings,
        private readonly RollupService $rollups,
    ) {}

    public function run(bool $dryRun = false, ?CarbonImmutable $now = null): PruneReport
    {
        $now = ($now ?? now()->toImmutable())->setTimezone(config('app.timezone'));

        $rawCutoff = $now->subDays($this->settings->raw_retention_days)->startOfHour();
        $hourlyCutoff = $now->subDays($this->settings->hourly_retention_days)->startOfDay();
        $dailyCutoff = $now->subDays($this->settings->daily_retention_days)->startOfDay();

        $rolledHours = $this->rollExpiredRawHours($rawCutoff, $dryRun);
        $probeResults = $this->delete(ProbeResult::query()->where('checked_at', '<', $rawCutoff), $dryRun);

        $rolledDays = $this->rollExpiredHourlyDays($hourlyCutoff, $dryRun);
        $hourly = $this->delete($this->rollupsBefore(RollupGranularity::Hour, $hourlyCutoff), $dryRun);

        $daily = $this->delete($this->rollupsBefore(RollupGranularity::Day, $dailyCutoff), $dryRun);
        $stateChanges = $this->delete(StateChange::query()->where('changed_at', '<', $dailyCutoff), $dryRun);

        return new PruneReport($dryRun, $rolledHours, $rolledDays, $probeResults, $hourly, $daily, $stateChanges);
    }

    /** Süresi dolacak ham sonuçların, özeti henüz yazılmamış saatlerini özetler; özetlenen saat sayısını döndürür. */
    private function rollExpiredRawHours(CarbonImmutable $cutoff, bool $dryRun): int
    {
        $oldest = ProbeResult::query()->where('checked_at', '<', $cutoff)->min('checked_at');

        if ($oldest === null) {
            return 0;
        }

        $rolled = 0;

        for ($hour = CarbonImmutable::parse($oldest, config('app.timezone'))->startOfHour(); $hour->lessThan($cutoff); $hour = $hour->addHour()) {
            if ($this->missingHourlyBuckets($hour) === 0) {
                continue;
            }

            if (! $dryRun) {
                $this->rollups->rollHour($hour);
            }

            $rolled++;
        }

        return $rolled;
    }

    /** Süresi dolacak saatlik özetlerin, günlüğü henüz yazılmamış günlerini özetler; özetlenen gün sayısını döndürür. */
    private function rollExpiredHourlyDays(CarbonImmutable $cutoff, bool $dryRun): int
    {
        $oldest = Rollup::query()
            ->where('granularity', RollupGranularity::Hour)
            ->where('bucket_start', '<', $cutoff)
            ->min('bucket_start');

        if ($oldest === null) {
            return 0;
        }

        $rolled = 0;

        for ($day = CarbonImmutable::parse($oldest, config('app.timezone'))->startOfDay(); $day->lessThan($cutoff); $day = $day->addDay()) {
            if ($this->missingDailyBuckets($day) === 0) {
                continue;
            }

            if (! $dryRun) {
                $this->rollups->rollDay($day);
            }

            $rolled++;
        }

        return $rolled;
    }

    /** Günün saatlik özeti olup günlük özeti bulunmayan izleyici sayısı (izleyici başına denetlenir). */
    private function missingDailyBuckets(CarbonImmutable $day): int
    {
        $withHourly = Rollup::query()
            ->where('granularity', RollupGranularity::Hour)
            ->where('bucket_start', '>=', $day)->where('bucket_start', '<', $day->addDay())
            ->distinct()->pluck('monitor_id');

        if ($withHourly->isEmpty()) {
            return 0;
        }

        $summarised = Rollup::query()
            ->where('granularity', RollupGranularity::Day)->where('bucket_start', $day)
            ->whereIn('monitor_id', $withHourly)->pluck('monitor_id');

        return $withHourly->diff($summarised)->count();
    }

    /**
     * Saatte ham sonucu olup o saatin özet satırı bulunmayan izleyici sayısı. Denetim izleyici başına yapılır:
     * bir izleyicinin kovası varsa diğerinin eksik kovası gizlenmez (ham veri silinmeden önce hepsi özetlenir).
     */
    private function missingHourlyBuckets(CarbonImmutable $hour): int
    {
        $withRaw = ProbeResult::query()
            ->where('checked_at', '>=', $hour)->where('checked_at', '<', $hour->addHour())
            ->distinct()->pluck('monitor_id');

        if ($withRaw->isEmpty()) {
            return 0;
        }

        $summarised = Rollup::query()
            ->where('granularity', RollupGranularity::Hour)->where('bucket_start', $hour)
            ->whereIn('monitor_id', $withRaw)->pluck('monitor_id');

        return $withRaw->diff($summarised)->count();
    }

    /** @return Builder<Rollup> */
    private function rollupsBefore(RollupGranularity $granularity, CarbonImmutable $cutoff): Builder
    {
        return Rollup::query()->where('granularity', $granularity)->where('bucket_start', '<', $cutoff);
    }

    /**
     * Sorguyla eşleşen satırları parça parça siler (kuru çalıştırmada yalnızca sayar); silinen/silinecek sayıyı döndürür.
     *
     * @param  Builder<*>  $query
     */
    private function delete(Builder $query, bool $dryRun): int
    {
        if ($dryRun) {
            return $query->count();
        }

        $total = 0;

        do {
            $deleted = (clone $query)->limit(self::DELETE_CHUNK)->delete();
            $total += $deleted;
        } while ($deleted === self::DELETE_CHUNK);

        return $total;
    }
}
