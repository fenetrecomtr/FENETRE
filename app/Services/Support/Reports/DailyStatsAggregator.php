<?php

namespace App\Services\Support\Reports;

use App\Models\Support\CsatResponse;
use App\Models\Support\DailyStat;
use App\Models\Support\Ticket;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

/**
 * Günlük destek özetlerini hesaplar ve `support_daily_stats` tablosuna yazar (idempotent). Her gün için "tüm
 * kuyruklar" satırı (`queue_id` boş) ve etkinliği olan kuyruk başına bir satır üretilir.
 *
 * Gün sınırı uygulama saat dilimindedir. Tanımlar:
 *  - açılan: o gün oluşan (spam hariç) talepler; çözülen: o gün çözülen talepler
 *  - yeniden açılan: o gün `çözüldü -> açık` geçişi (etkinlik günlüğünden)
 *  - ilk yanıt / çözüm süresi: saniye; yüzdelikler en yakın sıra yöntemiyle
 *  - SLA: kararı verilmiş talepler (yanıtlanmış ya da vadesi geçmiş); uyum = vadeden önce tamamlanan
 *  - memnuniyet: o gün cevaplanan anketlerin puan toplamı ve sayısı
 */
class DailyStatsAggregator
{
    /** Tüm kuyrukları temsil eden anahtar. */
    public const ALL = 0;

    /**
     * Bir günün özetini hesaplar (yazmaz).
     *
     * @return array<int, array<string, int|null>> Kuyruk kimliği (0 = tümü) -> sütun değerleri
     */
    public function compute(CarbonInterface $day): array
    {
        $start = CarbonImmutable::instance($day)->startOfDay();
        $end = $start->endOfDay();
        $now = now();
        $rows = [self::ALL => $this->blank()];

        $created = Ticket::query()->notSpam()->whereBetween('created_at', [$start, $end])
            ->get(['queue_id', 'created_at', 'first_responded_at', 'first_response_due_at', 'resolved_at', 'resolution_due_at']);

        $firstResponses = [];

        foreach ($created as $ticket) {
            foreach ([self::ALL, (int) $ticket->queue_id] as $key) {
                $rows[$key] ??= $this->blank();
                $rows[$key]['created']++;

                if ($ticket->first_responded_at !== null) {
                    $firstResponses[$key][] = max(0, (int) $ticket->created_at->diffInSeconds($ticket->first_responded_at, true));
                }

                $this->countSla($rows[$key], 'sla_first', $ticket->first_responded_at, $ticket->first_response_due_at, $now);
                $this->countSla($rows[$key], 'sla_resolution', $ticket->resolved_at, $ticket->resolution_due_at, $now);
            }
        }

        $resolutions = [];

        foreach (Ticket::query()->notSpam()->whereBetween('resolved_at', [$start, $end])->get(['queue_id', 'created_at', 'resolved_at']) as $ticket) {
            foreach ([self::ALL, (int) $ticket->queue_id] as $key) {
                $rows[$key] ??= $this->blank();
                $rows[$key]['resolved']++;
                $resolutions[$key][] = max(0, (int) $ticket->created_at->diffInSeconds($ticket->resolved_at, true));
            }
        }

        foreach ($this->reopenedByQueue($start, $end) as $queueId => $count) {
            foreach ([self::ALL, $queueId] as $key) {
                $rows[$key] ??= $this->blank();
                $rows[$key]['reopened'] += $count;
            }
        }

        foreach (CsatResponse::query()->whereNotNull('rating')->whereBetween('responded_at', [$start, $end])->get(['queue_id', 'rating']) as $survey) {
            foreach ([self::ALL, (int) $survey->queue_id] as $key) {
                $rows[$key] ??= $this->blank();
                $rows[$key]['csat_sum'] += (int) $survey->rating;
                $rows[$key]['csat_count']++;
            }
        }

        foreach ($rows as $key => &$row) {
            $row['first_response_p50_seconds'] = Percentile::of($firstResponses[$key] ?? [], 50);
            $row['first_response_p90_seconds'] = Percentile::of($firstResponses[$key] ?? [], 90);
            $row['resolution_p50_seconds'] = Percentile::of($resolutions[$key] ?? [], 50);
        }

        return $rows;
    }

    /** Aralıktaki her günü hesaplayıp tabloya yazar; yazılan gün sayısını döndürür. */
    public function aggregate(CarbonInterface $from, CarbonInterface $until): int
    {
        $filter = new ReportFilter($from, $until);

        foreach ($filter->days() as $day) {
            $this->store($day, $this->compute($day));
        }

        return count($filter->days());
    }

    /** @param array<int, array<string, int|null>> $rows */
    private function store(CarbonImmutable $day, array $rows): void
    {
        DB::transaction(function () use ($day, $rows): void {
            $date = $day->toDateString();

            // Etkinliği olmayan kuyruk satırı tutulmaz; önceki hesaptan kalanı da silinir.
            DailyStat::query()->where('date', $date)->delete();

            foreach ($rows as $key => $row) {
                if ($key !== self::ALL && array_sum(array_map('intval', $row)) === 0) {
                    continue;
                }

                (new DailyStat)->forceFill([...$row, 'date' => $date, 'queue_id' => $key === self::ALL ? null : $key])->save();
            }
        });
    }

    /** @return array<string, int|null> */
    private function blank(): array
    {
        return [
            'created' => 0, 'resolved' => 0, 'reopened' => 0,
            'first_response_p50_seconds' => null, 'first_response_p90_seconds' => null, 'resolution_p50_seconds' => null,
            'sla_first_met' => 0, 'sla_first_total' => 0, 'sla_resolution_met' => 0, 'sla_resolution_total' => 0,
            'csat_sum' => 0, 'csat_count' => 0,
        ];
    }

    /**
     * Karar verilmiş (tamamlanmış ya da vadesi geçmiş) talebi SLA sayaçlarına ekler.
     *
     * @param  array<string, int|null>  $row
     */
    private function countSla(array &$row, string $prefix, ?CarbonInterface $done, ?CarbonInterface $due, CarbonInterface $now): void
    {
        if ($due === null || ($done === null && $due->gt($now))) {
            return;
        }

        $row[$prefix.'_total']++;

        if ($done !== null && $done->lte($due)) {
            $row[$prefix.'_met']++;
        }
    }

    /** @return array<int, int> Kuyruk kimliği -> o gün yeniden açılan talep sayısı */
    private function reopenedByQueue(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $events = Activity::query()
            ->where('log_name', 'support')
            ->where('event', 'status_changed')
            ->where('subject_type', (new Ticket)->getMorphClass())
            ->where('properties->from', 'resolved')
            ->where('properties->to', 'open')
            ->whereBetween('created_at', [$start, $end])
            ->pluck('subject_id');

        if ($events->isEmpty()) {
            return [];
        }

        return Ticket::query()->withTrashed()->whereIn('id', $events->unique())->pluck('queue_id', 'id')
            ->reduce(function (array $carry, int $queueId, int $ticketId) use ($events): array {
                $carry[$queueId] = ($carry[$queueId] ?? 0) + $events->filter(fn ($id): bool => (int) $id === $ticketId)->count();

                return $carry;
            }, []);
    }
}
