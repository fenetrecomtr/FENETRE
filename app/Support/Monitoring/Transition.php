<?php

namespace App\Support\Monitoring;

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\StateReason;

/** Durum makinesinin bir gözlem sonrası ürettiği sonuç: yeni sağlık, neden ve yeni sayaçlar. */
final readonly class Transition
{
    public function __construct(
        public ?HealthState $from,
        public ?HealthState $to,
        public StateReason $reason,
        public int $consecutiveFailures,
        public int $consecutiveSuccesses,
        public int $consecutiveSlow,
        public bool $counted,
    ) {}

    /** Altta yatan sağlık değişti mi? */
    public function changed(): bool
    {
        return $this->from !== $this->to;
    }
}
