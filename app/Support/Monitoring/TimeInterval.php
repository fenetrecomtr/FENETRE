<?php

namespace App\Support\Monitoring;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/** Yarı açık zaman aralığı [başlangıç, bitiş). Kesinti ve bakım sürelerinin kesişimini hesaplamak için kullanılır. */
final readonly class TimeInterval
{
    public function __construct(
        public CarbonImmutable $start,
        public CarbonImmutable $end,
    ) {
        if ($end->lessThan($start)) {
            throw new InvalidArgumentException('Interval end must not be before its start.');
        }
    }

    public function seconds(): int
    {
        return $this->end->getTimestamp() - $this->start->getTimestamp();
    }

    /** Verilen aralığa kırpılmış kesişim; kesişim yoksa null. */
    public function clampedTo(self $bounds): ?self
    {
        $start = $this->start->greaterThan($bounds->start) ? $this->start : $bounds->start;
        $end = $this->end->lessThan($bounds->end) ? $this->end : $bounds->end;

        return $end->greaterThan($start) ? new self($start, $end) : null;
    }

    public function contains(CarbonImmutable $moment): bool
    {
        return $moment->greaterThanOrEqualTo($this->start) && $moment->lessThan($this->end);
    }

    /**
     * Çakışan veya bitişik aralıkları birleştirir (sonuç başlangıca göre sıralı, birbirinden ayrık).
     *
     * @param  list<self>  $intervals
     * @return list<self>
     */
    public static function merge(array $intervals): array
    {
        usort($intervals, fn (self $a, self $b): int => $a->start->getTimestamp() <=> $b->start->getTimestamp());

        $merged = [];

        foreach ($intervals as $interval) {
            $last = end($merged);

            if ($last !== false && $interval->start->lessThanOrEqualTo($last->end)) {
                $merged[array_key_last($merged)] = new self($last->start, $last->end->greaterThan($interval->end) ? $last->end : $interval->end);

                continue;
            }

            $merged[] = $interval;
        }

        return $merged;
    }

    /**
     * Birleştirilmiş toplam sürenin başka bir birleştirilmiş kümeyle kesişen saniyesi.
     *
     * @param  list<self>  $a
     * @param  list<self>  $b
     */
    public static function overlapSeconds(array $a, array $b): int
    {
        $total = 0;

        foreach ($a as $left) {
            foreach ($b as $right) {
                $overlap = $left->clampedTo($right);
                $total += $overlap?->seconds() ?? 0;
            }
        }

        return $total;
    }
}
