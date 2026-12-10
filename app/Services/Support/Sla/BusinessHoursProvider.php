<?php

namespace App\Services\Support\Sla;

use App\Models\Support\SupportHoliday;
use App\Settings\GeneralSettings;

/**
 * Güncel çalışma takvimini kurar: kaynak `GeneralSettings.working_hours` + `support_holidays`,
 * saat dilimi `config('support.timezone')` (boşsa uygulama saat dilimi). İstek başına bir kez okunur.
 */
class BusinessHoursProvider
{
    private ?BusinessHours $cached = null;

    public function __construct(private readonly GeneralSettings $settings) {}

    public function current(): BusinessHours
    {
        return $this->cached ??= new BusinessHours(
            $this->settings->working_hours,
            $this->holidays(),
            (string) (config('support.timezone') ?: config('app.timezone')),
            (int) config('support.sla.max_lookahead_days', 400),
        );
    }

    /** Önbelleği temizler (ayar veya tatil değiştiğinde uzun ömürlü süreçler için). */
    public function flush(): void
    {
        $this->cached = null;
    }

    /** @return list<array{date: string, recurring: bool, half_day_closes_at: string|null}> */
    private function holidays(): array
    {
        return array_values(SupportHoliday::query()->get()
            ->map(fn (SupportHoliday $holiday): array => [
                'date' => $holiday->date->format('Y-m-d'),
                'recurring' => $holiday->is_recurring_yearly,
                'half_day_closes_at' => $holiday->half_day_closes_at,
            ])
            ->all());
    }
}
