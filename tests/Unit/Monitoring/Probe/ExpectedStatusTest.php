<?php

use App\Services\Monitoring\Probe\ExpectedStatus;

it('matches ranges and lists of status codes', function (?string $definition, int $status, bool $expected): void {
    expect(ExpectedStatus::parse($definition)->matches($status))->toBe($expected);
})->with([
    'default range start' => ['200-299', 200, true],
    'default range end' => ['200-299', 299, true],
    'default range outside' => ['200-299', 300, false],
    'list member' => ['200,204,301', 301, true],
    'list non member' => ['200,204,301', 302, false],
    'mixed list and range' => ['200, 301-302', 302, true],
    'null falls back to default' => [null, 204, true],
    'garbage falls back to default' => ['abc', 500, false],
    'garbage fallback accepts 200' => ['abc', 200, true],
    'inverted range ignored' => ['299-200', 250, true],
]);
