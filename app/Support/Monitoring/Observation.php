<?php

namespace App\Support\Monitoring;

use App\Enums\Monitoring\ProbeFailure;
use App\Enums\Monitoring\ProbeOutcome;
use Carbon\CarbonImmutable;

/**
 * Durum makinesine verilen tek bir denetim gözlemi (veritabanından bağımsız).
 *
 * `inMaintenance` bakım penceresinde alınan sonucu, `ignored` ise güvenilmez sayılan sonucu (ör. küresel
 * kesinti freni) işaretler; ikisi de sayaçları ve sağlığı değiştirmez.
 */
final readonly class Observation
{
    public function __construct(
        public ProbeOutcome $outcome,
        public CarbonImmutable $at,
        public ?ProbeFailure $failure = null,
        public ?int $latencyMs = null,
        public ?int $httpStatus = null,
        public ?CarbonImmutable $tlsExpiresAt = null,
        public bool $inMaintenance = false,
        public bool $ignored = false,
    ) {}

    /** Gözlem sağlık sayaçlarına ve dalgalanma dizisine girer mi? */
    public function isCounted(): bool
    {
        return ! $this->inMaintenance && ! $this->ignored;
    }

    /** Başarısızlık nedeni; belirtilmemişse `unknown`. */
    public function failureOrUnknown(): ProbeFailure
    {
        return $this->failure ?? ProbeFailure::Unknown;
    }
}
