<?php

namespace App\Support\Dashboard\Sources;

use App\Contracts\Dashboard\SupportMetrics;
use App\Enums\Support\TicketPriority;
use App\Models\Support\Ticket;
use App\Support\Dashboard\Cache\RemembersMetric;
use App\Support\Dashboard\DashboardDomain;
use App\Support\Dashboard\MetricResult;
use Carbon\CarbonInterval;
use Illuminate\Database\Eloquent\Builder;

/** Destek kuyruğu ölçümleri; yalnız üzerinde çalışılan (yeni/açık/bekleyen/askıda) ve spam olmayan biletler sayılır. */
final class EloquentSupportMetrics implements SupportMetrics
{
    use RemembersMetric;

    public function openCount(): MetricResult
    {
        return $this->count('open', fn (Builder $query) => $query);
    }

    public function urgentCount(): MetricResult
    {
        return $this->count('urgent', fn (Builder $query) => $query->where('priority', TicketPriority::Urgent->value));
    }

    /** Yanıt veya çözüm süresi geçmiş (SLA'sı duraklatılmamış) açık biletler. */
    public function overdueCount(): MetricResult
    {
        return $this->count('overdue', fn (Builder $query) => $query->whereNull('sla_paused_at')->where(function (Builder $inner): void {
            $inner->where(fn (Builder $q) => $q->whereNull('first_responded_at')->where('first_response_due_at', '<', now()))
                ->orWhere(fn (Builder $q) => $q->whereNull('resolved_at')->where('resolution_due_at', '<', now()));
        }));
    }

    public function unassignedCount(): MetricResult
    {
        return $this->count('unassigned', fn (Builder $query) => $query->whereNull('assignee_id'));
    }

    public function oldestOpenAge(): MetricResult
    {
        return $this->remember(DashboardDomain::Support, 'oldest_open_age', null, $this->ttl(), function (): MetricResult {
            $oldest = $this->base()->min('created_at');

            if ($oldest === null) {
                return MetricResult::empty();
            }

            return MetricResult::value(CarbonInterval::seconds((int) now()->diffInSeconds($oldest, true))->cascade());
        });
    }

    /**
     * @param  callable(Builder<Ticket>): Builder<Ticket>  $constrain
     * @return MetricResult<int>
     */
    private function count(string $metric, callable $constrain): MetricResult
    {
        return $this->remember(DashboardDomain::Support, $metric, null, $this->ttl(), fn (): MetricResult => MetricResult::value($constrain($this->base())->count()));
    }

    /** @return Builder<Ticket> */
    private function base(): Builder
    {
        return Ticket::query()->open()->notSpam();
    }

    private function ttl(): int
    {
        return (int) config('panel.dashboard.cache_ttl.support', 30);
    }
}
