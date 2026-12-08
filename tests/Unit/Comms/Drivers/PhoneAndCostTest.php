<?php

use App\Services\Comms\Sms\PhoneNormalizer;
use App\Services\Comms\Sms\SmsCostEstimator;

beforeEach(fn () => config(['comms.sms.default_country_prefix' => '+90']));

it('normalizes national and international numbers to E.164', function (string $input, ?string $expected) {
    expect(PhoneNormalizer::make()->toE164($input))->toBe($expected);
})->with([
    'national with leading zero' => ['0532 111 22 33', '+905321112233'],
    'national without zero' => ['532 111 22 33', '+905321112233'],
    'already E.164' => ['+905321112233', '+905321112233'],
    'double zero prefix' => ['0049 151 23456789', '+4915123456789'],
    'garbage' => ['abc', null],
    'too short' => ['12345', null],
    'empty' => ['', null],
]);

it('estimates segments and cost with decimal math', function () {
    config(['comms.sms.unit_prices' => ['90' => '0.4500', '*' => '1.2000']]);
    $estimator = new SmsCostEstimator(PhoneNormalizer::make());

    $turkish = $estimator->estimate(str_repeat('ş', 71), '+905321112233');
    $abroad = $estimator->estimate('Hello', '+4915123456789');

    expect($turkish['encoding'])->toBe('ucs2')
        ->and($turkish['segments'])->toBe(2)
        ->and($turkish['total'])->toBe('0.9000')
        ->and($abroad['encoding'])->toBe('gsm7')
        ->and($abroad['total'])->toBe('1.2000');
});
