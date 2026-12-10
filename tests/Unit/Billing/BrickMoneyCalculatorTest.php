<?php

use App\Services\Billing\Money\BrickMoneyCalculator;

beforeEach(function () {
    $this->money = new BrickMoneyCalculator;
});

it('rounds half up to the currency scale and returns four-decimal strings', function (string $input, string $expected) {
    expect($this->money->round($input, 'TRY'))->toBe($expected);
})->with([
    ['2.345', '2.3500'],
    ['2.344', '2.3400'],
    ['0.005', '0.0100'],
    ['10', '10.0000'],
    ['1234567890123.456', '1234567890123.4600'],
]);

it('adds decimals exactly without binary floating point error', function () {
    expect($this->money->add('0.1', '0.2'))->toBe('0.3000')
        ->and($this->money->sum(['0.10', '0.20', '0.30']))->toBe('0.6000')
        ->and($this->money->sum([]))->toBe('0.0000')
        ->and($this->money->subtract('1.00', '0.99'))->toBe('0.0100');
});

it('computes percentages with half-up rounding', function (string $amount, string $percent, string $expected) {
    expect($this->money->percentOf($amount, $percent, 'TRY'))->toBe($expected);
})->with([
    ['100.00', '20', '20.0000'],
    ['99.99', '18', '18.0000'],
    ['0.05', '10', '0.0100'],
    ['1000.00', '0.6', '6.0000'],
    ['33.33', '20.0000', '6.6700'],
]);

it('prorates amounts by day ratio', function () {
    expect($this->money->ratio('100.00', 1, 3, 'TRY'))->toBe('33.3300')
        ->and($this->money->ratio('100.00', 2, 3, 'TRY'))->toBe('66.6700')
        ->and($this->money->ratio('300.00', 0, 30, 'TRY'))->toBe('0.0000');

    expect(fn () => $this->money->ratio('100.00', 1, 0, 'TRY'))->toThrow(InvalidArgumentException::class);
});

it('multiplies by a factor and rounds to the currency', function () {
    expect($this->money->multiply('10.00', '1.005', 'EUR'))->toBe('10.0500')
        ->and($this->money->multiply('1000', '0.025', 'EUR'))->toBe('25.0000');
});

it('allocates a total across weights without losing a cent', function (string $total, array $weights, array $expected) {
    $shares = $this->money->allocate($total, $weights, 'TRY');

    expect($shares)->toBe($expected)
        ->and($this->money->sum($shares))->toBe($this->money->round($total, 'TRY'));
})->with([
    'equal thirds' => ['100.00', ['1', '1', '1'], ['33.3400', '33.3300', '33.3300']],
    'one cent over two' => ['0.01', ['1', '1'], ['0.0100', '0.0000']],
    'unequal weights' => ['100.01', ['70', '30'], ['70.0100', '30.0000']],
    'zero weight gets nothing' => ['10.00', ['0', '5'], ['0.0000', '10.0000']],
    'single line' => ['59.99', ['3'], ['59.9900']],
    'negative total keeps every cent' => ['-100.00', ['1', '1', '1'], ['-33.3300', '-33.3300', '-33.3400']],
]);

it('rejects invalid allocation input', function () {
    expect(fn () => $this->money->allocate('10.00', [], 'TRY'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $this->money->allocate('10.00', ['0', '0'], 'TRY'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $this->money->allocate('10.00', ['-1', '2'], 'TRY'))->toThrow(InvalidArgumentException::class);
});

it('converts to and from minor units', function () {
    expect($this->money->toMinorUnits('12.345', 'EUR'))->toBe('1235')
        ->and($this->money->toMinorUnits('0.99', 'USD'))->toBe('99')
        ->and($this->money->fromMinorUnits('1235', 'EUR'))->toBe('12.3500');
});

it('compares and classifies amounts', function () {
    expect($this->money->compare('1.10', '1.1'))->toBe(0)
        ->and($this->money->compare('2', '10'))->toBe(-1)
        ->and($this->money->isZero('0.0000'))->toBeTrue()
        ->and($this->money->isPositive('0.0001'))->toBeTrue()
        ->and($this->money->isPositive('-1'))->toBeFalse();
});
