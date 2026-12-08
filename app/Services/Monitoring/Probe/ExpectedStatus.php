<?php

namespace App\Services\Monitoring\Probe;

/** Beklenen HTTP durum kodları: aralık (`200-299`) ve virgüllü liste (`200,204,301-302`). */
final readonly class ExpectedStatus
{
    /** @param  list<array{0: int, 1: int}>  $ranges */
    private function __construct(private array $ranges) {}

    /** Geçersiz veya boş tanım güvenli varsayılana (`200-299`) düşer. */
    public static function parse(?string $definition): self
    {
        $ranges = [];

        foreach (explode(',', (string) $definition) as $part) {
            if (preg_match('/^\s*(\d{3})(?:\s*-\s*(\d{3}))?\s*$/', $part, $match) !== 1) {
                continue;
            }

            $from = (int) $match[1];
            $to = isset($match[2]) ? (int) $match[2] : $from;

            if ($from <= $to) {
                $ranges[] = [$from, $to];
            }
        }

        return new self($ranges === [] ? [[200, 299]] : $ranges);
    }

    public function matches(int $status): bool
    {
        foreach ($this->ranges as [$from, $to]) {
            if ($status >= $from && $status <= $to) {
                return true;
            }
        }

        return false;
    }
}
