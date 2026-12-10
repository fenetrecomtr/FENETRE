<?php

use App\Filament\Widgets\Dashboard\Support\MetricPresenter;

it('formats numbers with the thousands separator of the interface language', function (string $locale, string $expected) {
    app()->setLocale($locale);

    expect(MetricPresenter::number(12345))->toBe($expected);
})->with([['tr', '12.345'], ['en', '12,345'], ['de', '12.345'], ['nl', '12.345']]);
