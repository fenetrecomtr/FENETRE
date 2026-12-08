<?php

namespace App\Support\Monitoring;

/**
 * Bir dönemin denetim sayıları. `ok`, `slow` ve `failed` bakım dışı sonuçlardır; bakımda alınanlar
 * `maintenance` altında ayrı sayılır ve uptime paydasına girmez.
 */
final readonly class UptimeCounts
{
    public function __construct(
        public int $ok = 0,
        public int $slow = 0,
        public int $failed = 0,
        public int $maintenance = 0,
    ) {}

    /** Paydaya giren (bakım dışı) toplam sonuç sayısı. */
    public function counted(): int
    {
        return $this->ok + $this->slow + $this->failed;
    }

    public function plus(self $other): self
    {
        return new self(
            $this->ok + $other->ok,
            $this->slow + $other->slow,
            $this->failed + $other->failed,
            $this->maintenance + $other->maintenance,
        );
    }
}
