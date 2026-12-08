<?php

namespace App\Services\Billing\ExchangeRates;

use App\Contracts\Billing\ExchangeRateSource;
use App\Enums\Billing\ExchangeRateSource as Source;
use App\Enums\Currency;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Merkez bankası günlük kur yayınından (anahtarsız XML) kurları okur. Her para birimi pivot para birimine karşı
 * yayımlanır (1 birim yabancı para = X birim pivot); birim (`Unit`) çarpanı varsa kura bölünerek yansıtılır.
 */
final class TcmbRateFetcher implements ExchangeRateSource
{
    /**
     * @return list<RateQuote>
     *
     * @throws RequestException Yayına ulaşılamazsa
     * @throws RuntimeException Yayın ayrıştırılamazsa
     */
    public function fetch(): array
    {
        $response = Http::timeout((int) config('billing.exchange_rates.http_timeout_seconds'))
            ->retry(2, 250)
            ->get((string) config('billing.exchange_rates.tcmb_url'))
            ->throw();

        $xml = simplexml_load_string($response->body());

        if ($xml === false) {
            throw new RuntimeException('Kur yayını ayrıştırılamadı.');
        }

        $pivot = (string) config('billing.exchange_rates.pivot_currency');
        $field = (string) config('billing.exchange_rates.tcmb_field');
        $date = CarbonImmutable::createFromFormat('!m/d/Y', (string) $xml['Date']);
        $wanted = array_values(array_filter(
            array_map(fn (Currency $currency): string => $currency->value, Currency::cases()),
            fn (string $code): bool => $code !== $pivot,
        ));

        if ($date === null) {
            throw new RuntimeException('Kur yayınının tarihi okunamadı.');
        }

        $quotes = [];

        foreach ($xml->Currency as $node) {
            $code = (string) $node['CurrencyCode'];
            $value = trim((string) $node->{$field});
            $unit = max(1, (int) $node->Unit);

            if (! in_array($code, $wanted, true) || $value === '' || ! is_numeric($value)) {
                continue;
            }

            $quotes[] = new RateQuote(
                $code,
                $pivot,
                (string) BigDecimal::of($value)->dividedBy($unit, 8, RoundingMode::HalfUp),
                $date,
                Source::Tcmb,
            );
        }

        return $quotes;
    }
}
