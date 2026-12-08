<?php

namespace App\Support\Monitoring;

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\StateReason;

/** Görünen durum ve birincil nedeni. */
final readonly class ResolvedState
{
    public function __construct(
        public HealthState $state,
        public StateReason $reason,
    ) {}
}
