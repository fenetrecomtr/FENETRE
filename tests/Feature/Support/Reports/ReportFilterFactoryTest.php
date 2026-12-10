<?php

use App\Services\Support\Reports\ReportFilterFactory;

it('falls back to the default range when the filter dates are invalid or not text', function (mixed $from) {
    $filter = ReportFilterFactory::fromState(['from' => $from, 'until' => $from]);

    expect($filter->from->toDateString())->toBe(now()->subDays(ReportFilterFactory::DEFAULT_DAYS - 1)->toDateString())
        ->and($filter->until->toDateString())->toBe(now()->toDateString());
})->with(['garbage text' => ['not-a-date'], 'array value' => [['x']], 'blank' => ['  ']]);
