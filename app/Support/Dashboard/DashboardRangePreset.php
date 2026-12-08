<?php

namespace App\Support\Dashboard;

use Carbon\CarbonImmutable;

/** Kontrol Paneli tarih aralığı hazır seçenekleri. */
enum DashboardRangePreset: string
{
    case Last7Days = 'last_7_days';
    case Last30Days = 'last_30_days';
    case Last90Days = 'last_90_days';
    case ThisMonth = 'this_month';
    case LastMonth = 'last_month';
    case YearToDate = 'year_to_date';
    case Last12Months = 'last_12_months';
    case Custom = 'custom';

    /**
     * Seçeneği yarı açık `[başlangıç, bitiş)` aralığına çevirir. `Custom` için çağıran kendi aralığını verir.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function resolve(CarbonImmutable $now, string $timezone): array
    {
        $now = $now->setTimezone($timezone);
        $tomorrow = $now->startOfDay()->addDay();

        return match ($this) {
            self::Last7Days => [$tomorrow->subDays(7), $tomorrow],
            self::Last30Days, self::Custom => [$tomorrow->subDays(30), $tomorrow],
            self::Last90Days => [$tomorrow->subDays(90), $tomorrow],
            self::ThisMonth => [$now->startOfMonth(), $tomorrow],
            self::LastMonth => [$now->subMonthNoOverflow()->startOfMonth(), $now->startOfMonth()],
            self::YearToDate => [$now->startOfYear(), $tomorrow],
            self::Last12Months => [$now->startOfMonth()->subMonths(11), $tomorrow],
        };
    }
}
