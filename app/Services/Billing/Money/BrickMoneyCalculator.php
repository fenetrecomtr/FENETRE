<?php

namespace App\Services\Billing\Money;

use App\Contracts\Billing\MoneyCalculator;
use Brick\Math\BigDecimal;
use Brick\Math\BigInteger;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

/** `brick/math` ile kayıpsız para aritmetiği (HalfUp). Float bu sınıfta hiçbir yerde kullanılmaz. */
final class BrickMoneyCalculator implements MoneyCalculator
{
    /** Veritabanı sütunlarının (DECIMAL(19,4)) ondalık basamağı. */
    private const STORAGE_SCALE = 4;

    /** Desteklenen para birimlerinin ondalık basamağı; listede olmayan para biriminde iki basamak varsayılır. */
    private const CURRENCY_SCALES = ['TRY' => 2, 'EUR' => 2, 'USD' => 2, 'GBP' => 2];

    private const DEFAULT_SCALE = 2;

    /** @return int<0, max> */
    public function scale(string $currency): int
    {
        return self::CURRENCY_SCALES[strtoupper($currency)] ?? self::DEFAULT_SCALE;
    }

    public function round(string $amount, string $currency): string
    {
        return $this->format(BigDecimal::of($amount)->toScale($this->scale($currency), RoundingMode::HalfUp));
    }

    public function add(string $a, string $b): string
    {
        return $this->format(BigDecimal::of($a)->plus($b));
    }

    public function subtract(string $a, string $b): string
    {
        return $this->format(BigDecimal::of($a)->minus($b));
    }

    /** @param  list<string>  $amounts */
    public function sum(array $amounts): string
    {
        $total = BigDecimal::zero();

        foreach ($amounts as $amount) {
            $total = $total->plus($amount);
        }

        return $this->format($total);
    }

    public function multiply(string $amount, string $factor, string $currency): string
    {
        return $this->round((string) BigDecimal::of($amount)->multipliedBy($factor), $currency);
    }

    public function percentOf(string $amount, string $percent, string $currency): string
    {
        $exact = BigDecimal::of($amount)->multipliedBy($percent)->dividedBy('100', 12, RoundingMode::HalfUp);

        return $this->round((string) $exact, $currency);
    }

    public function ratio(string $amount, int $numerator, int $denominator, string $currency): string
    {
        if ($denominator <= 0) {
            throw new InvalidArgumentException('Oran paydası pozitif olmalıdır.');
        }

        $exact = BigDecimal::of($amount)->multipliedBy($numerator)->dividedBy($denominator, 12, RoundingMode::HalfUp);

        return $this->round((string) $exact, $currency);
    }

    public function allocate(string $total, array $weights, string $currency): array
    {
        if ($weights === []) {
            throw new InvalidArgumentException('Dağıtım için en az bir ağırlık gerekir.');
        }

        $scale = $this->scale($currency);
        $weightSum = BigDecimal::zero();

        foreach ($weights as $weight) {
            $decimal = BigDecimal::of($weight);

            if ($decimal->isNegative()) {
                throw new InvalidArgumentException('Ağırlıklar negatif olamaz.');
            }

            $weightSum = $weightSum->plus($decimal);
        }

        if ($weightSum->isZero()) {
            throw new InvalidArgumentException('Ağırlıklardan en az biri pozitif olmalıdır.');
        }

        $totalUnits = BigDecimal::of($total)->toScale($scale, RoundingMode::HalfUp)->withPointMovedRight($scale)->toBigInteger();

        $floors = [];
        $remainders = [];
        $distributed = BigInteger::zero();

        foreach ($weights as $index => $weight) {
            $exact = BigDecimal::of($totalUnits)->multipliedBy($weight)->dividedBy($weightSum, 12, RoundingMode::Floor);
            // Negatif toplamlarda da kalan her zaman >= 0 kalsın diye sıfıra değil, aşağıya yuvarlanır.
            $floor = $exact->toScale(0, RoundingMode::Floor);

            $floors[$index] = $floor->toBigInteger();
            $remainders[$index] = $exact->minus($floor);
            $distributed = $distributed->plus($floors[$index]);
        }

        // Kalan birimler en büyük kesirli kalanlara (eşitlikte öndeki satıra) birer birim dağıtılır.
        $leftover = $totalUnits->minus($distributed)->toInt();
        $order = array_keys($remainders);
        usort($order, fn (int $x, int $y): int => $remainders[$y]->compareTo($remainders[$x]) ?: $x <=> $y);

        foreach (array_slice($order, 0, max($leftover, 0)) as $index) {
            $floors[$index] = $floors[$index]->plus(1);
        }

        return array_values(array_map(
            fn (BigInteger $units): string => $this->format(BigDecimal::of($units)->withPointMovedLeft($scale)),
            $floors,
        ));
    }

    public function compare(string $a, string $b): int
    {
        return BigDecimal::of($a)->compareTo($b);
    }

    public function isZero(string $amount): bool
    {
        return BigDecimal::of($amount)->isZero();
    }

    public function isPositive(string $amount): bool
    {
        return BigDecimal::of($amount)->isPositive();
    }

    public function toMinorUnits(string $amount, string $currency): string
    {
        $scale = $this->scale($currency);

        return (string) BigDecimal::of($amount)->toScale($scale, RoundingMode::HalfUp)->withPointMovedRight($scale)->toBigInteger();
    }

    public function fromMinorUnits(string $minorUnits, string $currency): string
    {
        return $this->format(BigDecimal::of($minorUnits)->withPointMovedLeft($this->scale($currency)));
    }

    /** Sonucu veritabanı biçimine (dört ondalık basamak) getirir; yuvarlama gerekmez, basamak yalnız genişler. */
    private function format(BigDecimal $value): string
    {
        return (string) $value->toScale(self::STORAGE_SCALE, RoundingMode::HalfUp);
    }
}
