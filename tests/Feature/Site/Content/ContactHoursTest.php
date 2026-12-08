<?php

use App\Settings\GeneralSettings;
use App\Support\Site\BrandContact;
use Carbon\CarbonImmutable;

/*
| İletişim saatleri: aynı saatli ardışık günler tek satırda toplanır; araya giren farklı ya da tanımsız gün aralığı böler.
*/

/** @param  array<string, array{0: string, 1: string}|null>  $days  Gün => [açılış, kapanış] ya da kapalı için null. */
function weeklySchedule(array $days): void
{
    $general = app(GeneralSettings::class);
    $general->working_hours = array_map(fn (string $day, ?array $hours): array => [
        'day' => $day, 'is_open' => $hours !== null, 'opens_at' => $hours[0] ?? null, 'closes_at' => $hours[1] ?? null,
    ], array_keys($days), array_values($days));
    $general->save();
}

/** @return list<string> Satır etiketleri. */
function hourLabels(string $locale): array
{
    return array_column(app(BrandContact::class)->forLocale($locale)['hours'], 'label');
}

it('groups consecutive days with identical hours using an en dash in five languages', function (string $locale) {
    $office = ['09:00', '18:00'];
    weeklySchedule(['monday' => $office, 'tuesday' => $office, 'wednesday' => $office, 'thursday' => $office, 'friday' => $office, 'saturday' => null, 'sunday' => null]);
    $day = fn (string $name): string => mb_convert_case(CarbonImmutable::parse('next '.$name)->locale($locale)->isoFormat('dddd'), MB_CASE_TITLE_SIMPLE);

    expect(hourLabels($locale))->toBe([$day('monday').'–'.$day('friday'), $day('saturday').'–'.$day('sunday')]);
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('breaks a range at a day with different hours or a day that is not configured', function () {
    $office = ['09:00', '18:00'];
    weeklySchedule(['monday' => $office, 'tuesday' => $office, 'wednesday' => ['09:00', '12:00'], 'thursday' => $office, 'saturday' => $office]);

    expect(hourLabels('en'))->toBe(['Monday–Tuesday', 'Wednesday', 'Thursday', 'Saturday']);
});

it('marks the grouped row that contains today', function () {
    $office = ['09:00', '18:00'];
    weeklySchedule(['monday' => $office, 'tuesday' => $office, 'wednesday' => $office]);

    $rows = app(BrandContact::class)->forLocale('en', CarbonImmutable::parse('2026-12-01 10:00:00'))['hours'];

    expect($rows)->toHaveCount(1)->and($rows[0]['today'])->toBeTrue();
});
