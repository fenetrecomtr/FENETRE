<?php

namespace App\Services\Ops\Health;

use Illuminate\Support\Collection;

/** Denetim sonuçlarının özeti: en kötü durum ve durum başına sayılar. */
final readonly class HealthSummary
{
    /** @param  array<string, int>  $counts  Durum değeri => denetim sayısı */
    public function __construct(
        public HealthStatus $overall,
        public array $counts,
    ) {}

    /** @param  Collection<string, HealthStatus>  $statuses */
    public static function fromStatuses(Collection $statuses): self
    {
        $counts = array_fill_keys(array_map(fn (HealthStatus $status): string => $status->value, HealthStatus::cases()), 0);

        foreach ($statuses as $status) {
            $counts[$status->value]++;
        }

        $worst = $statuses->sortByDesc(fn (HealthStatus $status): int => $status->severity())->first();

        $overall = match (true) {
            $worst instanceof HealthStatus && $worst->isDegraded() => $worst,
            $statuses->isNotEmpty() && $counts[HealthStatus::Unknown->value] === $statuses->count() => HealthStatus::Unknown,
            default => HealthStatus::Ok,
        };

        return new self($overall, $counts);
    }
}
