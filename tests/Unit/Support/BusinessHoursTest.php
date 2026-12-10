<?php

use App\Services\Support\Sla\BusinessHours;
use Carbon\CarbonImmutable;

/** Pazartesi-Cuma 09:00-18:00. */
function officeWeek(string $timezone = 'Europe/Istanbul', array $holidays = []): BusinessHours
{
    $rows = collect(['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'])
        ->map(fn (string $day): array => ['day' => $day, 'is_open' => ! in_array($day, ['saturday', 'sunday'], true), 'opens_at' => '09:00', 'closes_at' => '18:00'])
        ->all();

    return new BusinessHours($rows, $holidays, $timezone);
}

function businessAt(string $time, string $timezone = 'Europe/Istanbul'): CarbonImmutable
{
    return CarbonImmutable::parse($time, $timezone);
}

it('adds business minutes within a single day', function () {
    $due = officeWeek()->addMinutes(businessAt('2026-12-07 10:00'), 90);

    expect($due->setTimezone('Europe/Istanbul')->format('Y-m-d H:i'))->toBe('2026-12-07 11:30');
});

it('rolls over closing time and the weekend', function () {
    // Cuma 17:00 + 120 dk: Cuma'da 60 dk, kalan 60 dk Pazartesi 09:00'dan sonra.
    $due = officeWeek()->addMinutes(businessAt('2026-12-11 17:00'), 120);

    expect($due->setTimezone('Europe/Istanbul')->format('Y-m-d H:i'))->toBe('2026-12-14 10:00');
});

it('starts counting at the next opening when the start is outside hours', function () {
    $hours = officeWeek();

    expect($hours->addMinutes(businessAt('2026-12-12 12:00'), 30)->setTimezone('Europe/Istanbul')->format('Y-m-d H:i'))->toBe('2026-12-14 09:30')
        ->and($hours->addMinutes(businessAt('2026-12-07 07:00'), 30)->setTimezone('Europe/Istanbul')->format('Y-m-d H:i'))->toBe('2026-12-07 09:30');
});

it('skips full-day holidays and honours half days', function () {
    $hours = officeWeek(holidays: [
        ['date' => '2026-12-08', 'recurring' => false, 'half_day_closes_at' => null],
        ['date' => '2026-12-09', 'recurring' => false, 'half_day_closes_at' => '12:00'],
    ]);

    // Pazartesi 17:00 + 120: Pazartesi 60 dk, Salı tatil, Çarşamba yarım gün (09:00-12:00) kalan 60 dk -> 10:00
    expect($hours->addMinutes(businessAt('2026-12-07 17:00'), 120)->setTimezone('Europe/Istanbul')->format('Y-m-d H:i'))->toBe('2026-12-09 10:00')
        ->and($hours->isOpenAt(businessAt('2026-12-09 13:00')))->toBeFalse()
        ->and($hours->isOpenAt(businessAt('2026-12-08 10:00')))->toBeFalse();
});

it('matches yearly recurring holidays in any year', function () {
    $hours = officeWeek(holidays: [['date' => '2020-12-10', 'recurring' => true, 'half_day_closes_at' => null]]);

    expect($hours->isOpenAt(businessAt('2026-12-10 10:00')))->toBeFalse()
        ->and($hours->isOpenAt(businessAt('2026-12-11 10:00')))->toBeTrue();
});

it('counts business minutes between two instants', function () {
    // Cuma 16:00 -> Pazartesi 10:00 = 120 + 60
    expect(officeWeek()->minutesBetween(businessAt('2026-12-11 16:00'), businessAt('2026-12-14 10:00')))->toBe(180)
        ->and(officeWeek()->minutesBetween(businessAt('2026-12-14 10:00'), businessAt('2026-12-11 16:00')))->toBe(0)
        ->and(officeWeek()->minutesBetween(businessAt('2026-12-12 10:00'), businessAt('2026-12-13 10:00')))->toBe(0);
});

it('finds the next opening', function () {
    expect(officeWeek()->nextOpening(businessAt('2026-12-11 19:00'))->setTimezone('Europe/Istanbul')->format('Y-m-d H:i'))->toBe('2026-12-14 09:00')
        ->and(officeWeek()->nextOpening(businessAt('2026-12-07 10:00'))->setTimezone('Europe/Istanbul')->format('H:i'))->toBe('10:00');
});

it('measures real elapsed time across the spring daylight saving jump', function () {
    $rows = [['day' => 'sunday', 'is_open' => true, 'opens_at' => '01:00', 'closes_at' => '05:00']];
    $hours = new BusinessHours($rows, [], 'Europe/Berlin');

    // 2026-03-29: 02:00 -> 03:00 yerel saat atlanır; 01:00-05:00 aralığında gerçek süre 180 dk.
    expect($hours->minutesBetween(businessAt('2026-03-29 01:00', 'Europe/Berlin'), businessAt('2026-03-29 05:00', 'Europe/Berlin')))->toBe(180);
});

it('falls back to calendar minutes when no open day is configured', function () {
    $hours = new BusinessHours([['day' => 'monday', 'is_open' => false, 'opens_at' => '09:00', 'closes_at' => '18:00']], [], 'UTC');

    expect($hours->isUnconfigured())->toBeTrue()
        ->and($hours->addMinutes(businessAt('2026-12-12 12:00', 'UTC'), 90)->format('Y-m-d H:i'))->toBe('2026-12-12 13:30')
        ->and($hours->minutesBetween(businessAt('2026-12-12 12:00', 'UTC'), businessAt('2026-12-12 14:00', 'UTC')))->toBe(120);
});
