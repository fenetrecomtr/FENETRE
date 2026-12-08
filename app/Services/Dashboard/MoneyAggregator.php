<?php

namespace App\Services\Dashboard;

use App\Enums\BillingPeriod;
use App\Enums\Currency;
use App\Support\Money;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Para birimi başına toplama ve aylığa normalleştirme. Hesap `brick/math` ile yapılır (float yok); FARKLI para
 * birimleri asla toplanmaz — kur dönüşümü bu sitede yoktur.
 */
final class MoneyAggregator
{
    /** Saklanan tutarların ondalık basamağı (`DECIMAL(19,4)`). */
    public const SCALE = 4;

    /**
     * Tutarı ödeme dönemine göre aylığa çevirir: aylık x1, yıllık /12 (bankacı yuvarlaması), tek seferlik hariç (null).
     */
    public function monthly(string $amount, BillingPeriod|string $period): ?string
    {
        $period = $period instanceof BillingPeriod ? $period : BillingPeriod::tryFrom($period);
        $value = BigDecimal::of($amount);

        return match ($period) {
            BillingPeriod::Monthly => (string) $value->toScale(self::SCALE, RoundingMode::HalfEven),
            BillingPeriod::Yearly => (string) $value->dividedBy(12, self::SCALE, RoundingMode::HalfEven),
            default => null,
        };
    }

    /**
     * Para birimi anahtarlı toplama tablosuna tutar ekler.
     *
     * @param  array<string, string>  $totals
     * @return array<string, string>
     */
    public function add(array $totals, string $currency, string $amount): array
    {
        $totals[$currency] = (string) BigDecimal::of($totals[$currency] ?? '0')->plus($amount)->toScale(self::SCALE, RoundingMode::HalfEven);

        return $totals;
    }

    /**
     * Toplam tablosundan `Money` haritası üretir. Süzgeçte para birimi seçiliyse yalnız o birim, değilse tüm
     * desteklenen birimler döner (olmayan birim gerçek sıfırdır).
     *
     * @param  array<string, string>  $totals
     * @return array<string, Money>
     */
    public function toMoney(array $totals, ?Currency $only): array
    {
        $currencies = $only === null ? Currency::cases() : [$only];
        $result = [];

        foreach ($currencies as $currency) {
            $result[$currency->value] = new Money((string) BigDecimal::of($totals[$currency->value] ?? '0')->toScale(self::SCALE, RoundingMode::HalfEven), $currency->value);
        }

        return $result;
    }
}
