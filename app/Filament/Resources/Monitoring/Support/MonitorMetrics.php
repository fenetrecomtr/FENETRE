<?php

namespace App\Filament\Resources\Monitoring\Support;

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\ProbeOutcome;
use App\Enums\Monitoring\RollupGranularity;
use App\Enums\Monitoring\UptimePeriod;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\ProbeResult;
use App\Models\Monitoring\Rollup;
use App\Models\Monitoring\StateChange;
use App\Services\Monitoring\Rollup\UptimeReader;
use App\Support\Lang\Locales;
use App\Support\Monitoring\UptimeReport;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Panel ekranlarının okuma tarafı: uptime, gecikme istatistiği, grafik serisi ve gün/saat çizelgesi.
 *
 * Yalnızca okur; hesap kuralları `UptimeReader`/`UptimeCalculator` içindedir. Yüzdeler ondalık METİNdir (float yok).
 */
class MonitorMetrics
{
    /** Gecikme grafiğinde seçilebilir aralıklar. */
    public const RANGES = ['1h', '24h', '7d', '30d', '90d'];

    public function __construct(private readonly UptimeReader $uptime) {}

    /** İzleyicinin bir dönemdeki uptime sonucu. */
    public function uptime(InstallationMonitor $monitor, UptimePeriod $period): UptimeReport
    {
        return $this->uptime->forMonitor($monitor, $period);
    }

    /**
     * Son 24 saatin gecikme özeti (ham sonuçlardan): ortalama ve p95 (en yakın sıra yöntemi), milisaniye.
     *
     * @return array{average: ?int, p95: ?int, samples: int}
     */
    public function latencyStats(InstallationMonitor $monitor): array
    {
        $latencies = ProbeResult::query()
            ->where('monitor_id', $monitor->getKey())
            ->where('checked_at', '>=', now()->subDay())
            ->whereNotNull('latency_ms')
            ->where('outcome', '<>', ProbeOutcome::Fail)
            ->orderBy('latency_ms')
            ->pluck('latency_ms')
            ->map(fn ($value): int => (int) $value);

        $samples = $latencies->count();

        if ($samples === 0) {
            return ['average' => null, 'p95' => null, 'samples' => 0];
        }

        return [
            'average' => intdiv((int) $latencies->sum(), $samples),
            'p95' => $latencies->values()->get((int) ceil($samples * 95 / 100) - 1),
            'samples' => $samples,
        ];
    }

    /**
     * Gecikme grafiği serisi. Kısa aralıklar ham sonuçtan, uzun aralıklar saatlik/günlük özetten beslenir.
     * Etiket tarihleri etkin dilin biçimiyle (`Locales`) yazılır; yalnız saat (`H:i`) dilden bağımsız 24 saattir.
     *
     * @return array{labels: list<string>, latency: list<?int>, failures: list<?int>}
     */
    public function latencySeries(InstallationMonitor $monitor, string $range): array
    {
        return match ($range) {
            '1h' => $this->rawSeries($monitor, CarbonImmutable::now()->subHour(), 1, 'H:i'),
            '24h' => $this->rawSeries($monitor, CarbonImmutable::now()->subDay(), 10, 'H:i'),
            '7d' => $this->rollupSeries($monitor, RollupGranularity::Hour, CarbonImmutable::now()->subDays(7), Locales::dateTimeFormat()),
            '30d' => $this->rollupSeries($monitor, RollupGranularity::Hour, CarbonImmutable::now()->subDays(30), Locales::dateTimeFormat()),
            default => $this->rollupSeries($monitor, RollupGranularity::Day, CarbonImmutable::now()->subDays(90), Locales::dateFormat()),
        };
    }

    /**
     * Çizelge: her dilim için o dilimdeki en kötü durum. `$unit` 'day' veya 'hour'.
     *
     * @return list<array{start: CarbonImmutable, state: ?HealthState, changes: int, uptime: ?string}>
     */
    public function timeline(InstallationMonitor $monitor, string $unit, int $count): array
    {
        $now = CarbonImmutable::now();
        $first = $unit === 'day' ? $now->startOfDay()->subDays($count - 1) : $now->startOfHour()->subHours($count - 1);
        $step = fn (CarbonImmutable $at): CarbonImmutable => $unit === 'day' ? $at->addDay() : $at->addHour();

        $before = StateChange::query()
            ->where('monitor_id', $monitor->getKey())
            ->where('changed_at', '<', $first)
            ->orderByDesc('changed_at')
            ->first();

        /** @var Collection<int, StateChange> $changes */
        $changes = StateChange::query()
            ->where('monitor_id', $monitor->getKey())
            ->where('changed_at', '>=', $first)
            ->orderBy('changed_at')
            ->get();

        $uptimeByDay = $unit === 'day' ? $this->dailyUptime($monitor, $first) : [];
        $current = $before?->to_state;
        $slots = [];

        for ($slot = $first, $index = 0; $index < $count; $slot = $step($slot), $index++) {
            $end = $step($slot);
            $inSlot = $changes->filter(fn (StateChange $change): bool => $change->changed_at >= $slot && $change->changed_at < $end);
            $worst = $this->worst([$current, ...$inSlot->map(fn (StateChange $change): HealthState => $change->to_state)->all()]);
            $current = $inSlot->isEmpty() ? $current : $inSlot->last()->to_state;

            $slots[] = [
                'start' => $slot,
                'state' => $worst,
                'changes' => $inSlot->count(),
                'uptime' => $uptimeByDay[$slot->format('Y-m-d')] ?? null,
            ];
        }

        return $slots;
    }

    /**
     * En kötü durum; durum yoksa veya yalnız yardımcı durumlar varsa null.
     *
     * @param  list<HealthState|null>  $states
     */
    private function worst(array $states): ?HealthState
    {
        $worst = null;

        foreach (array_filter($states) as $state) {
            if ($state->severityRank() > ($worst?->severityRank() ?? 0)) {
                $worst = $state;
            }
        }

        return $worst;
    }

    /**
     * Günlük özetlerden gün başına uptime yüzdesi (ondalık metin, bir basamak).
     *
     * @return array<string, string>
     */
    private function dailyUptime(InstallationMonitor $monitor, CarbonImmutable $from): array
    {
        $uptime = [];

        Rollup::query()
            ->where('monitor_id', $monitor->getKey())
            ->where('granularity', RollupGranularity::Day)
            ->where('bucket_start', '>=', $from)
            ->get()
            ->each(function (Rollup $rollup) use (&$uptime): void {
                $measured = $rollup->ok_count + $rollup->slow_count + $rollup->failed_count;

                if ($measured > 0) {
                    $uptime[$rollup->bucket_start->format('Y-m-d')] = self::percentage($rollup->ok_count + $rollup->slow_count, $measured);
                }
            });

        return $uptime;
    }

    /**
     * Ham sonuçlardan, `$minutes` dakikalık kovalara ortalanmış seri.
     *
     * @return array{labels: list<string>, latency: list<?int>, failures: list<?int>}
     */
    private function rawSeries(InstallationMonitor $monitor, CarbonImmutable $from, int $minutes, string $format): array
    {
        $buckets = [];

        ProbeResult::query()
            ->where('monitor_id', $monitor->getKey())
            ->where('checked_at', '>=', $from)
            ->orderBy('checked_at')
            ->get(['checked_at', 'outcome', 'latency_ms'])
            ->each(function (ProbeResult $result) use (&$buckets, $minutes): void {
                $key = intdiv($result->checked_at->getTimestamp(), $minutes * 60) * $minutes * 60;
                $buckets[$key]['latencies'] ??= [];
                $buckets[$key]['failed'] = ($buckets[$key]['failed'] ?? 0) + ($result->outcome === ProbeOutcome::Fail ? 1 : 0);

                if ($result->latency_ms !== null && $result->outcome !== ProbeOutcome::Fail) {
                    $buckets[$key]['latencies'][] = $result->latency_ms;
                }
            });

        return $this->assemble($buckets, $format, fn (array $bucket): ?int => $bucket['latencies'] === [] ? null : intdiv(array_sum($bucket['latencies']), count($bucket['latencies'])));
    }

    /**
     * Saatlik/günlük özetlerden seri; başarısız dilimler hata işaretiyle birlikte döner.
     *
     * @return array{labels: list<string>, latency: list<?int>, failures: list<?int>}
     */
    private function rollupSeries(InstallationMonitor $monitor, RollupGranularity $granularity, CarbonImmutable $from, string $format): array
    {
        $buckets = [];

        Rollup::query()
            ->where('monitor_id', $monitor->getKey())
            ->where('granularity', $granularity)
            ->where('bucket_start', '>=', $from)
            ->orderBy('bucket_start')
            ->get()
            ->each(function (Rollup $rollup) use (&$buckets): void {
                $buckets[$rollup->bucket_start->getTimestamp()] = [
                    'average' => $rollup->latency_count > 0 ? intdiv($rollup->latency_sum_ms, $rollup->latency_count) : null,
                    'failed' => $rollup->failed_count,
                ];
            });

        return $this->assemble($buckets, $format, fn (array $bucket): ?int => $bucket['average']);
    }

    /**
     * @param  array<int, array<string, mixed>>  $buckets
     * @param  callable(array<string, mixed>): ?int  $latency
     * @return array{labels: list<string>, latency: list<?int>, failures: list<?int>}
     */
    private function assemble(array $buckets, string $format, callable $latency): array
    {
        ksort($buckets);
        $series = ['labels' => [], 'latency' => [], 'failures' => []];

        foreach ($buckets as $timestamp => $bucket) {
            $value = $latency($bucket);
            $series['labels'][] = CarbonImmutable::createFromTimestamp($timestamp)->setTimezone(config('app.timezone'))->format($format);
            $series['latency'][] = $value;
            // Hata işareti: başarısız denetim olan dilimde noktayı vurgulamak için değer (yoksa 0) yazılır.
            $series['failures'][] = $bucket['failed'] > 0 ? ($value ?? 0) : null;
        }

        return $series;
    }

    /** Ondalık metni gereksiz sıfırlardan arındırır (örn. "99.900" -> "99.9"). */
    public static function plain(string $decimal): string
    {
        return str_contains($decimal, '.') ? rtrim(rtrim($decimal, '0'), '.') : $decimal;
    }

    /** Pay/payda yüzdesi, bir ondalık basamak, ondalık METİN (örn. "99.9"). */
    public static function percentage(int $part, int $whole): string
    {
        return (string) BigDecimal::of($part * 100)->dividedBy($whole, 1, RoundingMode::Down);
    }

    /** Alt sorgudan gelen "binde" değerini yüzde metnine çevirir (örn. "999.0000" -> "99.9"); boşsa null. */
    public static function permilleToPercent(mixed $permille): ?string
    {
        return $permille === null ? null : (string) BigDecimal::of((string) $permille)->dividedBy(10, 1, RoundingMode::Down);
    }

    /**
     * Listede gösterilecek uptime alt sorgusu (saatlik özetlerden, binde cinsinden); `monitoring_monitors.id`'ye bağlıdır.
     *
     * @return Builder<Rollup>
     */
    public static function permilleSubquery(int $days): Builder
    {
        return Rollup::query()
            ->selectRaw('SUM(ok_count + slow_count) * 1000 / NULLIF(SUM(ok_count + slow_count + failed_count), 0)')
            ->whereColumn('monitor_id', (new InstallationMonitor)->qualifyColumn('id'))
            ->where('granularity', RollupGranularity::Hour)
            ->where('bucket_start', '>=', now()->subDays($days));
    }
}
