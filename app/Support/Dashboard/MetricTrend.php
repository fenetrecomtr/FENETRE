<?php

namespace App\Support\Dashboard;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Önceki döneme göre değişim. Tüm sayılar ondalık metindir (float yok); yüzde `brick/math` ile hesaplanır.
 * Önceki değer sıfırsa yüzde `null` olur (sıfıra bölme yok).
 */
final readonly class MetricTrend
{
    public function __construct(
        public string $previous,
        public string $delta,
        public ?string $percent,
        public Direction $direction,
        public bool $upIsGood = true,
    ) {}

    /** Güncel ve önceki değerden değişimi hesaplar. */
    public static function between(string $current, string $previous, bool $upIsGood = true): self
    {
        $current = BigDecimal::of($current);
        $previous = BigDecimal::of($previous);
        $delta = $current->minus($previous);

        return new self(
            previous: (string) $previous,
            delta: (string) $delta,
            percent: $previous->isZero() ? null : (string) $delta->multipliedBy(100)->dividedBy($previous, 2, RoundingMode::HalfUp),
            direction: match (true) {
                $delta->isPositive() => Direction::Up,
                $delta->isNegative() => Direction::Down,
                default => Direction::Flat,
            },
            upIsGood: $upIsGood,
        );
    }

    /** Değişim iyi yönde mi? (Düz değişim olumsuz sayılmaz; `true` döner.) */
    public function isFavourable(): bool
    {
        return match ($this->direction) {
            Direction::Up => $this->upIsGood,
            Direction::Down => ! $this->upIsGood,
            Direction::Flat => true,
        };
    }
}
