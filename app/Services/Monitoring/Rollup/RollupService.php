<?php

namespace App\Services\Monitoring\Rollup;

use App\Enums\Monitoring\ProbeOutcome;
use App\Enums\Monitoring\RollupGranularity;
use App\Models\Monitoring\ProbeResult;
use App\Models\Monitoring\Rollup;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Ham denetim sonuçlarını saatlik, saatlikleri günlük özetlere dönüştürür.
 *
 * Her dilim idempotenttir: aynı saat/gün yeniden hesaplanınca benzersiz anahtar (izleyici, dilim, başlangıç)
 * üzerinden güncellenir, çift satır oluşmaz. Sayaçlarda bakımdaki sonuçlar `maintenance_count` altında
 * ayrı tutulur (`total = ok + slow + failed + maintenance`); gecikme istatistikleri yalnız bakım dışı
 * başarılı yanıtlardan hesaplanır. Günlük p95, saatlik p95'lerin en yükseğidir (tutucu, belgeli yaklaşım).
 */
class RollupService
{
    /** Tek upsert'te yazılan en çok satır. */
    private const UPSERT_CHUNK = 200;

    /** @var list<string> Yeniden hesaplamada güncellenen sütunlar. */
    private const VALUE_COLUMNS = [
        'total_count', 'ok_count', 'slow_count', 'failed_count', 'maintenance_count', 'latency_sum_ms',
        'latency_count', 'latency_min_ms', 'latency_max_ms', 'latency_p95_ms', 'computed_at',
    ];

    /** Verilen saatin ham sonuçlarını özetler; yazılan (güncellenen) satır sayısını döndürür. */
    public function rollHour(CarbonInterface $hour): int
    {
        $start = $this->inAppTimezone($hour)->startOfHour();
        $end = $start->addHour();

        $rows = [];
        $current = null;
        $latencies = [];
        $written = 0;

        $results = ProbeResult::query()
            ->where('checked_at', '>=', $start)
            ->where('checked_at', '<', $end)
            ->orderBy('monitor_id')
            ->toBase()
            ->select(['monitor_id', 'outcome', 'in_maintenance', 'latency_ms'])
            ->cursor();

        foreach ($results as $result) {
            if ($current === null || $current['monitor_id'] !== (int) $result->monitor_id) {
                if ($current !== null) {
                    $rows[] = $this->hourRow($current, $latencies, $start);
                }

                $current = ['monitor_id' => (int) $result->monitor_id, 'ok' => 0, 'slow' => 0, 'failed' => 0, 'maintenance' => 0];
                $latencies = [];
            }

            if ($result->in_maintenance) {
                $current['maintenance']++;

                continue;
            }

            match ($result->outcome) {
                ProbeOutcome::Ok->value => $current['ok']++,
                ProbeOutcome::Slow->value => $current['slow']++,
                default => $current['failed']++,
            };

            if ($result->outcome !== ProbeOutcome::Fail->value && $result->latency_ms !== null) {
                $latencies[] = (int) $result->latency_ms;
            }

            if (count($rows) >= self::UPSERT_CHUNK) {
                $written += $this->upsert($rows);
                $rows = [];
            }
        }

        if ($current !== null) {
            $rows[] = $this->hourRow($current, $latencies, $start);
        }

        return $written + $this->upsert($rows);
    }

    /** Verilen günün saatlik özetlerini günlüğe toplar; yazılan satır sayısını döndürür. */
    public function rollDay(CarbonInterface $day): int
    {
        $start = $this->inAppTimezone($day)->startOfDay();
        $end = $start->addDay();

        $aggregates = Rollup::query()
            ->where('granularity', RollupGranularity::Hour)
            ->where('bucket_start', '>=', $start)
            ->where('bucket_start', '<', $end)
            ->groupBy('monitor_id')
            ->toBase()
            ->selectRaw(
                'monitor_id, SUM(total_count) AS total, SUM(ok_count) AS ok, SUM(slow_count) AS slow, '
                .'SUM(failed_count) AS failed, SUM(maintenance_count) AS maintenance, SUM(latency_sum_ms) AS latency_sum, '
                .'SUM(latency_count) AS latency_count, MIN(latency_min_ms) AS latency_min, '
                .'MAX(latency_max_ms) AS latency_max, MAX(latency_p95_ms) AS latency_p95',
            )
            ->get();

        $rows = $aggregates->map(fn (object $row): array => [
            'monitor_id' => (int) $row->monitor_id,
            'granularity' => RollupGranularity::Day->value,
            'bucket_start' => $this->format($start),
            'total_count' => (int) $row->total,
            'ok_count' => (int) $row->ok,
            'slow_count' => (int) $row->slow,
            'failed_count' => (int) $row->failed,
            'maintenance_count' => (int) $row->maintenance,
            'latency_sum_ms' => (int) $row->latency_sum,
            'latency_count' => (int) $row->latency_count,
            'latency_min_ms' => $row->latency_min === null ? null : (int) $row->latency_min,
            'latency_max_ms' => $row->latency_max === null ? null : (int) $row->latency_max,
            'latency_p95_ms' => $row->latency_p95 === null ? null : (int) $row->latency_p95,
            'computed_at' => $this->format(now()),
        ])->all();

        return $this->upsert(array_values($rows));
    }

    /**
     * Aralıktaki tüm saatleri, ardından tamamlanmış günleri yeniden hesaplar (geçiş/yedek sonrası onarım).
     * Yazılan toplam satır sayısını döndürür.
     */
    public function backfill(CarbonInterface $from, CarbonInterface $to): int
    {
        $written = 0;
        $hour = $this->inAppTimezone($from)->startOfHour();
        $limit = $this->inAppTimezone($to);

        for (; $hour->lessThan($limit); $hour = $hour->addHour()) {
            $written += $this->rollHour($hour);
        }

        $day = $this->inAppTimezone($from)->startOfDay();

        for (; $day->addDay()->lessThanOrEqualTo($limit); $day = $day->addDay()) {
            $written += $this->rollDay($day);
        }

        return $written;
    }

    /**
     * @param  array{monitor_id: int, ok: int, slow: int, failed: int, maintenance: int}  $counts
     * @param  list<int>  $latencies
     * @return array<string, mixed>
     */
    private function hourRow(array $counts, array $latencies, CarbonImmutable $start): array
    {
        sort($latencies);
        $count = count($latencies);

        return [
            'monitor_id' => $counts['monitor_id'],
            'granularity' => RollupGranularity::Hour->value,
            'bucket_start' => $this->format($start),
            'total_count' => $counts['ok'] + $counts['slow'] + $counts['failed'] + $counts['maintenance'],
            'ok_count' => $counts['ok'],
            'slow_count' => $counts['slow'],
            'failed_count' => $counts['failed'],
            'maintenance_count' => $counts['maintenance'],
            'latency_sum_ms' => array_sum($latencies),
            'latency_count' => $count,
            'latency_min_ms' => $latencies[0] ?? null,
            'latency_max_ms' => $latencies[$count - 1] ?? null,
            'latency_p95_ms' => $count === 0 ? null : $latencies[intdiv(95 * $count + 99, 100) - 1],
            'computed_at' => $this->format(now()),
        ];
    }

    /** @param  list<array<string, mixed>>  $rows */
    private function upsert(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        DB::transaction(function () use ($rows): void {
            foreach (array_chunk($rows, self::UPSERT_CHUNK) as $chunk) {
                Rollup::query()->upsert($chunk, ['monitor_id', 'granularity', 'bucket_start'], self::VALUE_COLUMNS);
            }
        });

        return count($rows);
    }

    /** Sorgu sınırları veritabanı yazım saat dilimiyle (uygulama saat dilimi) hizalı olmalıdır. */
    private function inAppTimezone(CarbonInterface $moment): CarbonImmutable
    {
        return CarbonImmutable::instance($moment)->setTimezone(config('app.timezone'));
    }

    private function format(CarbonInterface $moment): string
    {
        return $moment->copy()->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
    }
}
