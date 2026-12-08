<?php

namespace App\Services\Support\Sla;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Log;

/**
 * Çalışma takvimi: haftalık saatler + tatiller, belirli bir saat diliminde.
 *
 * Tüm hesaplar saniye hassasiyetindedir ve saf fonksiyondur (`Carbon::setTestNow` ile sınanır).
 * Hiç açık gün yoksa (yapılandırılmamış takvim) hesap takvim dakikasına düşer ve uyarı günlüğe yazılır;
 * 7/24 çalışma bunun yerine politikadaki `use_business_hours = false` ile ifade edilir.
 */
class BusinessHours
{
    /** @var array<string, array{0: string, 1: string}> Gün adı (monday...) => [açılış, kapanış] ("HH:MM"). */
    private array $weekly = [];

    /** @var array<string, string|null> Tarih (Y-m-d) => yarım gün kapanışı ("HH:MM") veya null (tam gün tatil). */
    private array $fixedHolidays = [];

    /** @var array<string, string|null> Ay-gün (m-d) => yarım gün kapanışı veya null. */
    private array $recurringHolidays = [];

    private readonly string $timezone;

    /**
     * @param  list<array{day: string, is_open: bool, opens_at: string, closes_at: string}>  $weeklyRows  Ayar satırları.
     * @param  iterable<array{date: string, recurring: bool, half_day_closes_at: string|null}>  $holidays
     */
    public function __construct(array $weeklyRows, iterable $holidays, string $timezone, private readonly int $maxLookaheadDays = 400)
    {
        $this->timezone = $timezone;

        foreach ($weeklyRows as $row) {
            if ($row['is_open'] && $row['opens_at'] < $row['closes_at']) {
                $this->weekly[strtolower($row['day'])] = [substr($row['opens_at'], 0, 5), substr($row['closes_at'], 0, 5)];
            }
        }

        foreach ($holidays as $holiday) {
            $closes = $holiday['half_day_closes_at'] !== null ? substr($holiday['half_day_closes_at'], 0, 5) : null;

            if ($holiday['recurring']) {
                $this->recurringHolidays[substr($holiday['date'], 5, 5)] = $closes;
            } else {
                $this->fixedHolidays[substr($holiday['date'], 0, 10)] = $closes;
            }
        }
    }

    /** Hiçbir gün açık değilse takvim yapılandırılmamıştır. */
    public function isUnconfigured(): bool
    {
        return $this->weekly === [];
    }

    public function isOpenAt(CarbonInterface $moment): bool
    {
        if ($this->isUnconfigured()) {
            return true;
        }

        $at = $moment->getTimestamp();
        $interval = $this->intervalFor(CarbonImmutable::createFromTimestamp($at, $this->timezone)->startOfDay());

        return $interval !== null && $at >= $interval[0] && $at < $interval[1];
    }

    /** Verilen andan sonraki ilk açık an (zaten açıksa aynı an). */
    public function nextOpening(CarbonInterface $from): CarbonImmutable
    {
        if ($this->isUnconfigured()) {
            return CarbonImmutable::instance($from);
        }

        $cursor = $from->getTimestamp();

        foreach ($this->days($from) as $interval) {
            if ($interval[1] > $cursor) {
                return CarbonImmutable::createFromTimestamp(max($interval[0], $cursor), $this->timezone);
            }
        }

        return CarbonImmutable::instance($from);
    }

    /** İş saatleri içinde `$minutes` dakika ilerletilmiş an. */
    public function addMinutes(CarbonInterface $from, int $minutes): CarbonImmutable
    {
        if ($this->isUnconfigured()) {
            Log::warning('Destek SLA: çalışma saatleri yapılandırılmamış, takvim dakikası kullanıldı.');

            return CarbonImmutable::instance($from)->addMinutes($minutes);
        }

        $remaining = $minutes * 60;
        $cursor = $from->getTimestamp();

        foreach ($this->days($from) as $interval) {
            $start = max($interval[0], $cursor);

            if ($start >= $interval[1]) {
                continue;
            }

            $available = $interval[1] - $start;

            if ($remaining <= $available) {
                return CarbonImmutable::createFromTimestamp($start + $remaining, $this->timezone);
            }

            $remaining -= $available;
        }

        // Arama penceresi doldu (pratikte ulaşılmaz): kalanı takvim süresi olarak ekle.
        return CarbonImmutable::createFromTimestamp($cursor + $remaining, $this->timezone);
    }

    /** İki an arasındaki iş dakikası (aşağı yuvarlanır). */
    public function minutesBetween(CarbonInterface $from, CarbonInterface $to): int
    {
        $start = $from->getTimestamp();
        $end = $to->getTimestamp();

        if ($end <= $start) {
            return 0;
        }

        if ($this->isUnconfigured()) {
            return intdiv($end - $start, 60);
        }

        $seconds = 0;

        foreach ($this->days($from) as $interval) {
            if ($interval[0] >= $end) {
                break;
            }

            $seconds += max(0, min($interval[1], $end) - max($interval[0], $start));
        }

        return intdiv($seconds, 60);
    }

    /**
     * `$from` gününden başlayarak açık aralıkları (epoch saniye) üretir.
     *
     * @return \Generator<int, array{0: int, 1: int}>
     */
    private function days(CarbonInterface $from): \Generator
    {
        $day = CarbonImmutable::createFromTimestamp($from->getTimestamp(), $this->timezone)->startOfDay();

        for ($i = 0; $i < $this->maxLookaheadDays; $i++, $day = $day->addDay()->startOfDay()) {
            $interval = $this->intervalFor($day);

            if ($interval !== null) {
                yield $interval;
            }
        }
    }

    /**
     * Günün açık aralığı (epoch saniye) veya kapalıysa null.
     *
     * @return array{0: int, 1: int}|null
     */
    private function intervalFor(CarbonImmutable $day): ?array
    {
        $hours = $this->weekly[strtolower($day->englishDayOfWeek)] ?? null;

        if ($hours === null) {
            return null;
        }

        $closesAt = $hours[1];
        $dateKey = $day->format('Y-m-d');
        $recurringKey = $day->format('m-d');

        $holiday = array_key_exists($dateKey, $this->fixedHolidays) ? [$this->fixedHolidays[$dateKey]]
            : (array_key_exists($recurringKey, $this->recurringHolidays) ? [$this->recurringHolidays[$recurringKey]] : null);

        if ($holiday !== null) {
            if ($holiday[0] === null || $holiday[0] <= $hours[0]) {
                return null;
            }

            $closesAt = min($closesAt, $holiday[0]);
        }

        return [$this->at($day, $hours[0]), $this->at($day, $closesAt)];
    }

    private function at(CarbonImmutable $day, string $time): int
    {
        [$hour, $minute] = array_map('intval', explode(':', $time));

        return $day->setTime($hour, $minute)->getTimestamp();
    }
}
