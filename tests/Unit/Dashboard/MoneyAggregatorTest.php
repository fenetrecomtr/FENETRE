<?php

use App\Enums\BillingPeriod;
use App\Enums\Currency;
use App\Services\Dashboard\MoneyAggregator;

it('normalizes amounts to monthly with banker rounding and skips one-time prices', function () {
    $money = new MoneyAggregator;

    expect($money->monthly('100.0000', BillingPeriod::Monthly))->toBe('100.0000')
        ->and($money->monthly('1200.0000', BillingPeriod::Yearly))->toBe('100.0000')
        ->and($money->monthly('100.0000', BillingPeriod::Yearly))->toBe('8.3333')
        ->and($money->monthly('0.0006', 'yearly'))->toBe('0.0000')
        ->and($money->monthly('0.0018', 'yearly'))->toBe('0.0002')
        ->and($money->monthly('500.0000', BillingPeriod::OneTime))->toBeNull()
        ->and($money->monthly('500.0000', 'garbage'))->toBeNull();
});

it('adds per currency without ever mixing currencies', function () {
    $money = new MoneyAggregator;

    $totals = $money->add([], 'TRY', '10.1000');
    $totals = $money->add($totals, 'TRY', '0.2000');
    $totals = $money->add($totals, 'EUR', '5');

    expect($totals)->toBe(['TRY' => '10.3000', 'EUR' => '5.0000']);
});

it('returns every supported currency with real zeros unless one is selected', function () {
    $money = new MoneyAggregator;

    $all = $money->toMoney(['USD' => '12.5000'], null);
    $one = $money->toMoney(['USD' => '12.5000'], Currency::TRY);

    expect(array_keys($all))->toBe(array_map(fn (Currency $c): string => $c->value, Currency::cases()))
        ->and($all['USD']->amount)->toBe('12.5000')
        ->and($all['TRY']->amount)->toBe('0.0000')
        ->and(array_keys($one))->toBe(['TRY'])
        ->and($one['TRY']->amount)->toBe('0.0000');
});
