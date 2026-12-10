<?php

namespace App\Services\Billing\ExchangeRates;

use App\Contracts\Billing\ExchangeRateSource;
use App\Contracts\Billing\MoneyCalculator;
use App\Enums\Billing\ExchangeRateSource as ExchangeRateSourceKey;
use App\Models\Billing\ExchangeRate;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonInterface;

/**
 * Kur kaydı ve çevirisi. Kurlar yalnız RAPORLAMA içindir: müşteriye gösterilen fiyatlar para birimi başına
 * katalog satırlarından gelir, kurdan türetilmez. Eski kur sınırdan (`max_age_days`) eskiyse çevirme yapılmaz (null).
 */
final class ExchangeRateService
{
    private const RATE_SCALE = 8;

    public function __construct(
        private readonly ExchangeRateSource $source,
        private readonly MoneyCalculator $money,
    ) {}

    /** Kaynaktaki güncel kurları salt-ekleme olarak kaydeder; yeni eklenen satır sayısını döndürür. */
    public function sync(): int
    {
        $created = 0;

        foreach ($this->source->fetch() as $quote) {
            $created += ExchangeRate::query()->insertOrIgnore([
                'base_currency' => $quote->base,
                'quote_currency' => $quote->quote,
                'rate' => $quote->rate,
                'rate_date' => $quote->date->toDateString(),
                'source' => $quote->source->value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $created;
    }

    /** Elle kur girişi (kaynak: manuel); aynı gün için kayıt varsa değiştirilmez. */
    public function recordManual(string $base, string $quote, string $rate, CarbonInterface $date): bool
    {
        return ExchangeRate::query()->insertOrIgnore([
            'base_currency' => $base,
            'quote_currency' => $quote,
            'rate' => $rate,
            'rate_date' => $date->toDateString(),
            'source' => ExchangeRateSourceKey::Manual->value,
            'created_at' => now(),
            'updated_at' => now(),
        ]) > 0;
    }

    /**
     * 1 birim `$from` kaç birim `$to` eder? Doğrudan, ters veya pivot para birimi üzerinden çapraz kurla çözülür.
     * Güncel kur bulunamazsa null.
     */
    public function rate(string $from, string $to, ?CarbonInterface $on = null): ?string
    {
        $on ??= now();

        if ($from === $to) {
            return (string) BigDecimal::one()->toScale(self::RATE_SCALE);
        }

        $rate = $this->resolve($from, $to, $on);

        return $rate === null ? null : (string) $rate->toScale(self::RATE_SCALE, RoundingMode::HalfUp);
    }

    /** Tutarı hedef para birimine çevirir (hedef para biriminin ondalığına yuvarlanır); kur yoksa null. */
    public function convert(string $amount, string $from, string $to, ?CarbonInterface $on = null): ?string
    {
        $rate = $this->rate($from, $to, $on);

        return $rate === null ? null : $this->money->multiply($amount, $rate, $to);
    }

    /** Ödemeye yazılacak raporlama anlık görüntüsü; raporlama para biriminde kur yoksa null. */
    public function snapshot(string $amount, string $currency, ?CarbonInterface $on = null): ?ReportingSnapshot
    {
        $reporting = (string) config('billing.reporting_currency');
        $rate = $this->rate($currency, $reporting, $on);

        if ($rate === null) {
            return null;
        }

        return new ReportingSnapshot($reporting, $rate, $this->money->multiply($amount, $rate, $reporting));
    }

    private function resolve(string $from, string $to, CarbonInterface $on): ?BigDecimal
    {
        $direct = $this->direct($from, $to, $on);

        if ($direct !== null) {
            return $direct;
        }

        $inverse = $this->direct($to, $from, $on);

        if ($inverse !== null) {
            return BigDecimal::one()->dividedBy($inverse, self::RATE_SCALE + 4, RoundingMode::HalfUp);
        }

        $pivot = (string) config('billing.exchange_rates.pivot_currency');

        if ($pivot === $from || $pivot === $to) {
            return null;
        }

        $first = $this->resolve($from, $pivot, $on);
        $second = $this->resolve($pivot, $to, $on);

        return $first !== null && $second !== null ? $first->multipliedBy($second) : null;
    }

    /** Verilen günden önceki en yeni doğrudan kur (güncellik sınırı içinde). */
    private function direct(string $base, string $quote, CarbonInterface $on): ?BigDecimal
    {
        $oldest = $on->copy()->subDays((int) config('billing.exchange_rates.max_age_days'));

        $row = ExchangeRate::query()
            ->where('base_currency', $base)
            ->where('quote_currency', $quote)
            ->whereDate('rate_date', '<=', $on->toDateString())
            ->whereDate('rate_date', '>=', $oldest->toDateString())
            ->orderByDesc('rate_date')
            ->first();

        return $row === null ? null : BigDecimal::of($row->rate);
    }
}
