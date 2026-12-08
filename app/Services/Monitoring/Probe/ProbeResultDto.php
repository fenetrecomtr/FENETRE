<?php

namespace App\Services\Monitoring\Probe;

use App\Enums\Monitoring\ProbeFailure;
use App\Enums\Monitoring\ProbeOutcome;
use App\Support\Monitoring\Observation;
use Carbon\CarbonImmutable;

/**
 * Tek bir aktif denetimin ham sonucu. Süreler milisaniyedir; ölçülemeyen kalem null kalır.
 * Değerlendirici bunu `Observation`'a çevirip durum makinesine verir.
 */
final readonly class ProbeResultDto
{
    public function __construct(
        public ProbeOutcome $outcome,
        public CarbonImmutable $checkedAt,
        public ?ProbeFailure $failure = null,
        public ?int $httpStatus = null,
        public ?int $latencyMs = null,
        public ?int $ttfbMs = null,
        public ?int $dnsMs = null,
        public ?int $connectMs = null,
        public ?int $tlsMs = null,
        public ?string $resolvedIp = null,
        public ?CarbonImmutable $tlsExpiresAt = null,
        public bool $isRetry = false,
    ) {}

    /** Hedefe hiç ulaşılmadan (geçersiz/engellenen hedef, DNS...) başarısız sonuç. */
    public static function failed(ProbeFailure $failure, CarbonImmutable $at, ?int $latencyMs = null, ?string $ip = null, ?int $httpStatus = null): self
    {
        return new self(ProbeOutcome::Fail, $at, $failure, $httpStatus, $latencyMs, resolvedIp: $ip);
    }

    /** Aynı sonucun yeniden deneme işareti taşıyan kopyası. */
    public function withRetry(bool $isRetry): self
    {
        return new self($this->outcome, $this->checkedAt, $this->failure, $this->httpStatus, $this->latencyMs, $this->ttfbMs, $this->dnsMs, $this->connectMs, $this->tlsMs, $this->resolvedIp, $this->tlsExpiresAt, $isRetry);
    }

    public function toObservation(bool $inMaintenance = false, bool $ignored = false): Observation
    {
        return new Observation(
            outcome: $this->outcome,
            at: $this->checkedAt,
            failure: $this->failure,
            latencyMs: $this->latencyMs,
            httpStatus: $this->httpStatus,
            tlsExpiresAt: $this->tlsExpiresAt,
            inMaintenance: $inMaintenance,
            ignored: $ignored,
        );
    }
}
