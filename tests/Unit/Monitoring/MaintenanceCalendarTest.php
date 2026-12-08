<?php

use App\Enums\Monitoring\MaintenanceRecurrence;
use App\Models\Monitoring\MaintenanceWindow;
use App\Services\Monitoring\Core\MaintenanceCalendar;
use Carbon\CarbonImmutable;

/** Kaydedilmemiş bir pencere kurar (takvim hesabı veritabanına dokunmaz). */
function calendarWindow(string $startsAtUtc, int $minutes, MaintenanceRecurrence $recurrence = MaintenanceRecurrence::None, string $timezone = 'UTC', ?string $endsAtUtc = null): MaintenanceWindow
{
    return new MaintenanceWindow([
        'title' => 'Window',
        'starts_at' => $startsAtUtc,
        'duration_minutes' => $minutes,
        'timezone' => $timezone,
        'recurrence' => $recurrence,
        'recurrence_ends_at' => $endsAtUtc,
    ]);
}

function calendarAt(string $moment): CarbonImmutable
{
    return CarbonImmutable::parse($moment, 'UTC');
}

/** @return list<string> Gerçekleşmelerin yerel başlangıçları (Y-m-d H:i). */
function localStarts(array $occurrences, string $timezone): array
{
    return array_map(fn ($occurrence): string => $occurrence->start->setTimezone($timezone)->format('Y-m-d H:i'), $occurrences);
}

it('returns a one-off window only when it overlaps the range', function (): void {
    $window = calendarWindow('2026-12-10 10:00:00', 60);
    $calendar = new MaintenanceCalendar;

    expect($calendar->occurrencesBetween($window, calendarAt('2026-12-10 09:00'), calendarAt('2026-12-10 10:30')))->toHaveCount(1)
        ->and($calendar->occurrencesBetween($window, calendarAt('2026-12-10 10:59'), calendarAt('2026-12-10 12:00')))->toHaveCount(1)
        ->and($calendar->occurrencesBetween($window, calendarAt('2026-12-10 11:00'), calendarAt('2026-12-10 12:00')))->toHaveCount(0)
        ->and($calendar->occurrencesBetween($window, calendarAt('2026-12-10 08:00'), calendarAt('2026-12-10 10:00')))->toHaveCount(0);
});

it('repeats daily', function (): void {
    $window = calendarWindow('2026-12-01 02:00:00', 30, MaintenanceRecurrence::Daily);

    $occurrences = (new MaintenanceCalendar)->occurrencesBetween($window, calendarAt('2026-12-10 00:00'), calendarAt('2026-12-13 00:00'));

    expect(localStarts($occurrences, 'UTC'))->toBe(['2026-12-10 02:00', '2026-12-11 02:00', '2026-12-12 02:00']);
});

it('repeats weekly on the same weekday', function (): void {
    $window = calendarWindow('2026-12-02 22:00:00', 120, MaintenanceRecurrence::Weekly);

    $occurrences = (new MaintenanceCalendar)->occurrencesBetween($window, calendarAt('2026-12-20 00:00'), calendarAt('2027-01-10 00:00'));

    expect(localStarts($occurrences, 'UTC'))->toBe(['2026-12-23 22:00', '2026-12-30 22:00', '2027-01-06 22:00']);
});

it('clamps a monthly window started on the 31st to the last day of shorter months', function (): void {
    $window = calendarWindow('2026-01-31 03:00:00', 60, MaintenanceRecurrence::Monthly);

    $occurrences = (new MaintenanceCalendar)->occurrencesBetween($window, calendarAt('2026-02-01 00:00'), calendarAt('2026-06-01 00:00'));

    expect(localStarts($occurrences, 'UTC'))->toBe(['2026-02-28 03:00', '2026-03-31 03:00', '2026-04-30 03:00', '2026-05-31 03:00']);
});

it('keeps the local wall-clock time across a daylight saving change', function (): void {
    // Europe/Berlin: 2027-03-28 saat 02:00 -> 03:00 (yaz saati). Yerel 04:00 UTC+1'de 03:00 UTC, UTC+2'de 02:00 UTC'dir.
    $window = calendarWindow('2027-03-26 03:00:00', 60, MaintenanceRecurrence::Daily, 'Europe/Berlin');

    $occurrences = (new MaintenanceCalendar)->occurrencesBetween($window, calendarAt('2027-03-26 00:00'), calendarAt('2027-03-31 00:00'));

    expect(localStarts($occurrences, 'Europe/Berlin'))->toBe([
        '2027-03-26 04:00', '2027-03-27 04:00', '2027-03-28 04:00', '2027-03-29 04:00', '2027-03-30 04:00',
    ]);

    $utcHours = array_map(fn ($occurrence): string => $occurrence->start->utc()->format('H:i'), $occurrences);

    expect($utcHours)->toBe(['03:00', '03:00', '02:00', '02:00', '02:00']);
});

it('keeps the wall-clock time on a fixed-offset zone such as Istanbul', function (): void {
    $window = calendarWindow('2026-12-01 23:00:00', 60, MaintenanceRecurrence::Daily, 'Europe/Istanbul');

    $occurrences = (new MaintenanceCalendar)->occurrencesBetween($window, calendarAt('2026-12-05 00:00'), calendarAt('2026-12-07 00:00'));

    expect(localStarts($occurrences, 'Europe/Istanbul'))->toBe(['2026-12-06 02:00', '2026-12-07 02:00']);
});

it('stops repeating after the recurrence end', function (): void {
    $window = calendarWindow('2026-12-01 02:00:00', 30, MaintenanceRecurrence::Daily, endsAtUtc: '2026-12-03 02:00:00');

    $occurrences = (new MaintenanceCalendar)->occurrencesBetween($window, calendarAt('2026-12-01 00:00'), calendarAt('2026-12-31 00:00'));

    expect(localStarts($occurrences, 'UTC'))->toBe(['2026-12-01 02:00', '2026-12-02 02:00', '2026-12-03 02:00']);
});

it('handles a window that crosses midnight and overlaps the next day range', function (): void {
    $window = calendarWindow('2026-12-10 23:00:00', 180, MaintenanceRecurrence::Daily);

    $occurrences = (new MaintenanceCalendar)->occurrencesBetween($window, calendarAt('2026-12-12 00:00'), calendarAt('2026-12-12 01:00'));

    expect($occurrences)->toHaveCount(1)
        ->and($occurrences[0]->start->format('Y-m-d H:i'))->toBe('2026-12-11 23:00')
        ->and($occurrences[0]->end->format('Y-m-d H:i'))->toBe('2026-12-12 02:00');
});

it('reports overlapping occurrences of a window longer than its period', function (): void {
    // 3 günlük pencere her gün başlar: aynı anda 3 gerçekleşme sürer.
    $window = calendarWindow('2026-12-01 00:00:00', 3 * 1440, MaintenanceRecurrence::Daily);

    $occurrences = (new MaintenanceCalendar)->occurrencesBetween($window, calendarAt('2026-12-10 12:00'), calendarAt('2026-12-10 12:01'));

    expect($occurrences)->toHaveCount(3);
});

it('does not start occurrences before the first start', function (): void {
    $window = calendarWindow('2026-12-10 02:00:00', 30, MaintenanceRecurrence::Daily);

    $occurrences = (new MaintenanceCalendar)->occurrencesBetween($window, calendarAt('2026-12-01 00:00'), calendarAt('2026-12-11 00:00'));

    expect(localStarts($occurrences, 'UTC'))->toBe(['2026-12-10 02:00']);
});
