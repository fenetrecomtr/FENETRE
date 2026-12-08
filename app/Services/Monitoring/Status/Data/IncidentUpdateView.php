<?php

namespace App\Services\Monitoring\Status\Data;

use Carbon\CarbonImmutable;

/** Olayın halka açık güncelleme halkası. */
final readonly class IncidentUpdateView
{
    public function __construct(
        public string $kind,
        public string $kindLabel,
        public ?string $body,
        public CarbonImmutable $at,
    ) {}
}
