<?php

use App\Enums\Billing\ExchangeRateSource;
use App\Models\Billing\Exceptions\ImmutableRecord;
use App\Models\Billing\ExchangeRate;
use App\Services\Billing\ExchangeRates\ExchangeRateService;
use App\Services\Billing\ExchangeRates\TcmbRateFetcher;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->rates = app(ExchangeRateService::class);
    config(['billing.reporting_currency' => 'EUR', 'billing.exchange_rates.tcmb_url' => 'https://rates.test/today.xml']);
});

function tcmbFeed(): string
{
    return <<<'XML'
    <?xml version="1.0" encoding="UTF-8"?>
    <Tarih_Date Tarih="03.12.2026" Date="12/03/2026">
      <Currency CurrencyCode="USD"><Unit>1</Unit><ForexSelling>43.1234</ForexSelling></Currency>
      <Currency CurrencyCode="EUR"><Unit>1</Unit><ForexSelling>50.5000</ForexSelling></Currency>
      <Currency CurrencyCode="GBP"><Unit>1</Unit><ForexSelling>58.0000</ForexSelling></Currency>
      <Currency CurrencyCode="JPY"><Unit>100</Unit><ForexSelling>28.0000</ForexSelling></Currency>
      <Currency CurrencyCode="XXX"><Unit>1</Unit><ForexSelling></ForexSelling></Currency>
    </Tarih_Date>
    XML;
}

it('parses the central bank feed into pivot-currency quotes', function () {
    Http::fake(['rates.test/*' => Http::response(tcmbFeed())]);

    $quotes = collect(app(TcmbRateFetcher::class)->fetch())->keyBy('base');

    expect($quotes->keys()->sort()->values()->all())->toBe(['EUR', 'USD'])
        ->and($quotes['USD']->quote)->toBe('TRY')
        ->and($quotes['USD']->rate)->toBe('43.12340000')
        ->and($quotes['EUR']->date->toDateString())->toBe('2026-12-03');
});

it('stores synced rates append-only and ignores a repeated sync', function () {
    Http::fake(['rates.test/*' => Http::response(tcmbFeed())]);

    expect($this->rates->sync())->toBe(2)
        ->and($this->rates->sync())->toBe(0)
        ->and(ExchangeRate::query()->count())->toBe(2);
});

it('fails loudly when the feed is unavailable', function () {
    Http::fake(['rates.test/*' => Http::response('', 503)]);

    expect(fn () => $this->rates->sync())->toThrow(Exception::class);
});

it('resolves direct, inverse, identity and pivot rates', function () {
    $today = CarbonImmutable::now();
    ExchangeRate::factory()->pair('EUR', 'TRY', '50.00000000')->create();
    ExchangeRate::factory()->pair('USD', 'TRY', '40.00000000')->create();

    expect($this->rates->rate('EUR', 'TRY', $today))->toBe('50.00000000')
        ->and($this->rates->rate('TRY', 'EUR', $today))->toBe('0.02000000')
        ->and($this->rates->rate('TRY', 'TRY', $today))->toBe('1.00000000')
        ->and($this->rates->rate('USD', 'EUR', $today))->toBe('0.80000000')
        ->and($this->rates->rate('GBP', 'TRY', $today))->toBeNull();
});

it('uses the latest rate on or before the date and refuses stale ones', function () {
    ExchangeRate::factory()->pair('EUR', 'TRY', '49.00000000')->create(['rate_date' => now()->subDays(2)->toDateString()]);
    ExchangeRate::factory()->pair('EUR', 'TRY', '50.00000000')->create(['rate_date' => now()->toDateString()]);

    expect($this->rates->rate('EUR', 'TRY', now()->subDay()))->toBe('49.00000000')
        ->and($this->rates->rate('EUR', 'TRY', now()->addDays(30)))->toBeNull();
});

it('converts amounts and builds the reporting snapshot', function () {
    ExchangeRate::factory()->pair('EUR', 'TRY', '50.00000000')->create();

    $snapshot = $this->rates->snapshot('1200.00', 'TRY');

    expect($this->rates->convert('10.00', 'EUR', 'TRY'))->toBe('500.0000')
        ->and($snapshot->currency)->toBe('EUR')
        ->and($snapshot->rate)->toBe('0.02000000')
        ->and($snapshot->amount)->toBe('24.0000')
        ->and($this->rates->snapshot('10.00', 'USD'))->toBeNull();
});

it('records manual rates once per pair and day and never edits them', function () {
    expect($this->rates->recordManual('USD', 'TRY', '41.00000000', now()))->toBeTrue()
        ->and($this->rates->recordManual('USD', 'TRY', '42.00000000', now()))->toBeFalse();

    $rate = ExchangeRate::query()->firstOrFail();

    expect($rate->source)->toBe(ExchangeRateSource::Manual)
        ->and(fn () => $rate->forceFill(['rate' => '1.00000000'])->save())->toThrow(ImmutableRecord::class);
});
