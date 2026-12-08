<?php

namespace App\Enums\Monitoring;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Filament\Support\Contracts\HasLabel;

/** Uptime/SLA raporlama pencereleri. */
enum UptimePeriod: string implements HasLabel
{
    case Day = 'day';
    case Week = 'week';
    case Month30 = 'month30';
    case Quarter = 'quarter';
    case CalendarMonth = 'calendar_month';

    public function getLabel(): string
    {
        return __('monitoring.periods.'.$this->value);
    }

    /**
     * Pencerenin [başlangıç, bitiş) aralığı; bitiş her zaman `$now`'dur.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function range(CarbonInterface $now): array
    {
        $end = CarbonImmutable::instance($now);

        $start = match ($this) {
            self::Day => $end->subDay(),
            self::Week => $end->subDays(7),
            self::Month30 => $end->subDays(30),
            self::Quarter => $end->subDays(90),
            self::CalendarMonth => $end->startOfMonth(),
        };

        return [$start, $end];
    }
}
