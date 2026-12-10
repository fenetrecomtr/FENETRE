<?php

namespace App\Services\Support\Reports;

use App\Enums\Support\TicketChannel;
use App\Models\Support\CsatResponse;
use App\Models\Support\DailyStat;
use App\Models\Support\SupportCategory;
use App\Models\Support\SupportQueue;
use App\Models\Support\SupportTag;
use App\Models\Support\Ticket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Destek raporlarının tek okuma servisi. Hacim, SLA ve memnuniyet günlük özet tablosundan okunur; özeti henüz
 * yazılmamış geçmiş günler ilk okumada hesaplanıp tabloya yazılır, bugün ise her seferinde aynı tanımla anlık
 * hesaplanır; böylece zamanlayıcı geride kalsa da sayılar doğru olur ve aynı gün tekrar tekrar hesaplanmaz.
 * Süre yüzdelikleri ve kırılımlar doğrudan talep satırlarından hesaplanır (spam ve silinmiş talepler hariç).
 *
 * Yüzde değerleri tam sayı bölmesidir (`met * 100 / total`); para içermediği için ondalık kayması yoktur.
 */
class SupportReportService
{
    /** Yüzdelik için okunacak en çok talep (bellek sınırı). */
    private const PERCENTILE_SAMPLE = 20000;

    /** @var array<string, Collection<string, array<string, mixed>>> İstek boyunca günlük seri önbelleği. */
    private array $series = [];

    public function __construct(private readonly DailyStatsAggregator $aggregator) {}

    /**
     * @return array{
     *     created: int, resolved: int, reopened: int, open_now: int,
     *     first_response_p50: ?int, first_response_p90: ?int, resolution_p50: ?int, resolution_p90: ?int,
     *     sla_first_met: int, sla_first_total: int, sla_first_percent: ?int,
     *     sla_resolution_met: int, sla_resolution_total: int, sla_resolution_percent: ?int,
     *     csat_average: ?float, csat_count: int
     * }
     */
    public function overview(ReportFilter $filter): array
    {
        $totals = $this->dailySeries($filter)->reduce(function (array $carry, array $day): array {
            foreach (['created', 'resolved', 'reopened', 'sla_first_met', 'sla_first_total', 'sla_resolution_met', 'sla_resolution_total', 'csat_sum', 'csat_count'] as $column) {
                $carry[$column] += (int) $day[$column];
            }

            return $carry;
        }, array_fill_keys(['created', 'resolved', 'reopened', 'sla_first_met', 'sla_first_total', 'sla_resolution_met', 'sla_resolution_total', 'csat_sum', 'csat_count'], 0));

        $firstResponses = $this->durations($filter, 'created_at', 'first_responded_at');
        $resolutions = $this->durations($filter, 'created_at', 'resolved_at', 'resolved_at');

        return [
            'created' => $totals['created'],
            'resolved' => $totals['resolved'],
            'reopened' => $totals['reopened'],
            'open_now' => $this->openNow($filter),
            'first_response_p50' => Percentile::of($firstResponses, 50),
            'first_response_p90' => Percentile::of($firstResponses, 90),
            'resolution_p50' => Percentile::of($resolutions, 50),
            'resolution_p90' => Percentile::of($resolutions, 90),
            'sla_first_met' => $totals['sla_first_met'],
            'sla_first_total' => $totals['sla_first_total'],
            'sla_first_percent' => $this->percent($totals['sla_first_met'], $totals['sla_first_total']),
            'sla_resolution_met' => $totals['sla_resolution_met'],
            'sla_resolution_total' => $totals['sla_resolution_total'],
            'sla_resolution_percent' => $this->percent($totals['sla_resolution_met'], $totals['sla_resolution_total']),
            'csat_average' => $totals['csat_count'] === 0 ? null : round($totals['csat_sum'] / $totals['csat_count'], 2),
            'csat_count' => $totals['csat_count'],
        ];
    }

    /**
     * Günlük açılan/çözülen serisi (boş günler sıfırla doldurulur).
     *
     * @return list<array{date: string, created: int, resolved: int}>
     */
    public function volumeSeries(ReportFilter $filter): array
    {
        return array_values($this->dailySeries($filter)->map(fn (array $day, string $date): array => [
            'date' => $date,
            'created' => (int) $day['created'],
            'resolved' => (int) $day['resolved'],
        ])->all());
    }

    /**
     * Cevaplanan anketlerin 1-5 puan dağılımı.
     *
     * @return array<int, int>
     */
    public function csatDistribution(ReportFilter $filter): array
    {
        $counts = CsatResponse::query()
            ->whereNotNull('rating')
            ->whereBetween('responded_at', [$filter->from, $filter->until])
            ->when($filter->queueId !== null, fn ($query) => $query->where('queue_id', $filter->queueId))
            ->selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        return collect(range(1, 5))->mapWithKeys(fn (int $rating): array => [$rating => (int) ($counts[$rating] ?? 0)])->all();
    }

    /**
     * Açılan taleplerin boyuta göre dağılımı (en çoktan aza).
     *
     * @param  'queue'|'category'|'channel'|'tag'  $dimension
     * @return list<array{label: string, count: int}>
     */
    public function breakdown(ReportFilter $filter, string $dimension): array
    {
        $base = Ticket::query()->notSpam()
            ->whereBetween('support_tickets.created_at', [$filter->from, $filter->until])
            ->when($filter->queueId !== null, fn ($query) => $query->where('support_tickets.queue_id', $filter->queueId));

        return match ($dimension) {
            'queue' => $this->labelled($base->selectRaw('queue_id as ref, COUNT(*) as total')->groupBy('queue_id')->pluck('total', 'ref'), fn (Collection $ids): array => SupportQueue::query()->withTrashed()->whereIn('id', $ids)->get()->mapWithKeys(fn (SupportQueue $queue): array => [$queue->getKey() => (string) $queue->name])->all()),
            'category' => $this->labelled($base->selectRaw('COALESCE(category_id, 0) as ref, COUNT(*) as total')->groupBy('category_id')->pluck('total', 'ref'), fn (Collection $ids): array => [0 => __('support_portal.reports.charts.uncategorized')] + SupportCategory::query()->withTrashed()->whereIn('id', $ids)->get()->mapWithKeys(fn (SupportCategory $category): array => [$category->getKey() => (string) $category->name])->all()),
            'channel' => $this->labelled($base->selectRaw('channel as ref, COUNT(*) as total')->groupBy('channel')->pluck('total', 'ref'), fn (Collection $ids): array => $ids->mapWithKeys(fn ($channel): array => [$channel => TicketChannel::from($channel)->getLabel()])->all()),
            'tag' => $this->labelled($base->join('support_ticket_tag', 'support_ticket_tag.ticket_id', '=', 'support_tickets.id')->select('support_ticket_tag.tag_id as ref')->selectRaw('COUNT(*) as total')->groupBy('support_ticket_tag.tag_id')->pluck('total', 'ref'), fn (Collection $ids): array => SupportTag::query()->whereIn('id', $ids)->pluck('name', 'id')->map(fn ($name): string => (string) $name)->all()),
        };
    }

    /**
     * Ajan başına çözülen talep, ortalama ilk yanıt, yeniden açılma oranı, memnuniyet ve açık yük.
     *
     * @return list<array{agent: string, resolved: int, first_response_avg: ?int, reopen_percent: ?int, csat_average: ?float, open_load: int}>
     */
    public function agents(ReportFilter $filter): array
    {
        $resolved = Ticket::query()->toBase()->where('is_spam', false)->whereNotNull('assignee_id')
            ->whereBetween('resolved_at', [$filter->from, $filter->until])
            ->when($filter->queueId !== null, fn ($query) => $query->where('queue_id', $filter->queueId))
            ->selectRaw('assignee_id, COUNT(*) as resolved, AVG(TIMESTAMPDIFF(SECOND, created_at, first_responded_at)) as first_avg, SUM(reopened_count > 0) as reopened')
            ->groupBy('assignee_id')
            ->get()
            ->keyBy('assignee_id');

        $csat = CsatResponse::query()->whereNotNull('rating')->whereNotNull('agent_id')
            ->whereBetween('responded_at', [$filter->from, $filter->until])
            ->when($filter->queueId !== null, fn ($query) => $query->where('queue_id', $filter->queueId))
            ->selectRaw('agent_id, AVG(rating) as average')->groupBy('agent_id')->pluck('average', 'agent_id');

        $load = Ticket::query()->open()->notSpam()->whereNotNull('assignee_id')
            ->when($filter->queueId !== null, fn ($query) => $query->where('queue_id', $filter->queueId))
            ->selectRaw('assignee_id, COUNT(*) as total')->groupBy('assignee_id')->pluck('total', 'assignee_id');

        $agentIds = $resolved->keys()->merge($load->keys())->unique();
        $names = User::query()->whereIn('id', $agentIds)->pluck('name', 'id');

        return array_values($agentIds->map(function (int $id) use ($resolved, $csat, $load, $names): array {
            $row = $resolved->get($id);
            $count = (int) ($row->resolved ?? 0);

            return [
                'agent' => (string) ($names[$id] ?? '#'.$id),
                'resolved' => $count,
                'first_response_avg' => $row?->first_avg === null ? null : (int) round((float) $row->first_avg),
                'reopen_percent' => $count === 0 ? null : $this->percent((int) $row->reopened, $count),
                'csat_average' => isset($csat[$id]) ? round((float) $csat[$id], 2) : null,
                'open_load' => (int) ($load[$id] ?? 0),
            ];
        })->sortByDesc('resolved')->all());
    }

    /**
     * Aralıktaki her gün için özet (kuyruk süzülmüşse o kuyruğun, değilse tüm kuyrukların).
     * Tabloda satırı olan geçmiş günler tablodan, diğerleri anlık hesaplanır.
     *
     * @return Collection<string, array<string, mixed>>
     */
    private function dailySeries(ReportFilter $filter): Collection
    {
        return $this->series[$filter->from->toDateString().'|'.$filter->until->toDateString().'|'.($filter->queueId ?? 0)] ??= $this->buildDailySeries($filter);
    }

    /**
     * Özeti saklanmamış GEÇMİŞ günler (toplayıcı devreye girmeden önceki günler, kapalı kalan zamanlayıcı) bir kez
     * hesaplanıp `daily_stats`'e yazılır; sonraki her rapor/widget yalnız tablodan okur. Anlık hesap yalnız bugün içindir
     * (bugün zamanlayıcıda da sürekli güncellenir).
     *
     * @return Collection<string, array<string, mixed>>
     */
    private function buildDailySeries(ReportFilter $filter): Collection
    {
        $from = $filter->from->toDateString();
        $until = $filter->until->toDateString();
        $today = now()->toDateString();

        $storedDates = $this->storedDates($from, $until);

        foreach ($filter->days() as $day) {
            if ($day->toDateString() < $today && ! $storedDates->has($day->toDateString())) {
                $this->aggregator->aggregate($day, $day);
            }
        }

        $stored = DailyStat::query()
            ->whereBetween('date', [$from, $until])
            ->when($filter->queueId === null, fn ($query) => $query->whereNull('queue_id'), fn ($query) => $query->where('queue_id', $filter->queueId))
            ->get()
            ->mapWithKeys(fn (DailyStat $row): array => [Carbon::parse($row->date)->toDateString() => $row->attributesToArray()]);

        $key = $filter->queueId ?? DailyStatsAggregator::ALL;

        return collect($filter->days())->mapWithKeys(function (CarbonImmutable $day) use ($stored, $today, $key): array {
            $date = $day->toDateString();

            // Geçmiş gün artık tablodadır (kuyruk satırı yoksa o kuyruk o gün etkinliksizdir); bugün anlık hesaplanır.
            return [$date => $date < $today ? ($stored[$date] ?? $this->empty()) : ($this->aggregator->compute($day)[$key] ?? $this->empty())];
        });
    }

    /**
     * Özet satırı (tüm kuyruklar) bulunan günler.
     *
     * @return Collection<string, int>
     */
    private function storedDates(string $from, string $until): Collection
    {
        return DailyStat::query()
            ->whereBetween('date', [$from, $until])
            ->whereNull('queue_id')
            ->pluck('date')
            ->map(fn ($date): string => CarbonImmutable::parse($date)->toDateString())
            ->flip();
    }

    /** @return array<string, mixed> */
    private function empty(): array
    {
        return array_fill_keys(['created', 'resolved', 'reopened', 'sla_first_met', 'sla_first_total', 'sla_resolution_met', 'sla_resolution_total', 'csat_sum', 'csat_count'], 0);
    }

    /**
     * Aralıkta açılan (ya da `$window` sütununa göre tamamlanan) taleplerin sürelerini saniye olarak döndürür.
     *
     * @return list<int>
     */
    private function durations(ReportFilter $filter, string $from, string $to, string $window = 'created_at'): array
    {
        return array_values(Ticket::query()->notSpam()->whereNotNull($to)
            ->whereBetween($window, [$filter->from, $filter->until])
            ->when($filter->queueId !== null, fn ($query) => $query->where('queue_id', $filter->queueId))
            ->limit(self::PERCENTILE_SAMPLE)
            ->get([$from, $to])
            // Süre negatif olamaz (saat kayması): sıfıra kırpılır.
            ->map(fn (Ticket $ticket): int => max(0, $ticket->getAttribute($to)->getTimestamp() - $ticket->getAttribute($from)->getTimestamp()))
            ->all());
    }

    private function openNow(ReportFilter $filter): int
    {
        return Ticket::query()->open()->notSpam()
            ->when($filter->queueId !== null, fn ($query) => $query->where('queue_id', $filter->queueId))
            ->count();
    }

    private function percent(int $met, int $total): ?int
    {
        return $total === 0 ? null : intdiv($met * 100, $total);
    }

    /**
     * Sayıları ad etiketleriyle eşler ve çoktan aza sıralar.
     *
     * @param  Collection<int|string, int>  $counts
     * @param  callable(Collection<int, int|string>): array<int|string, string>  $labels
     * @return list<array{label: string, count: int}>
     */
    private function labelled(Collection $counts, callable $labels): array
    {
        $names = $labels($counts->keys());

        return array_values($counts->map(fn ($total, $ref): array => ['label' => (string) ($names[$ref] ?? '#'.$ref), 'count' => (int) $total])
            ->sortByDesc('count')->all());
    }
}
