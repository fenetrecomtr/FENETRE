<?php

namespace App\Support\Monitoring;

/**
 * Uptime sonucu. Yüzde ve kapsama ondalık METİN olarak tutulur; veri yoksa yüzde null'dır.
 * `insufficientData`: kapsama %90'ın altındaysa yüzdeye güvenilmemelidir.
 */
final readonly class UptimeReport
{
    public function __construct(
        public ?string $percentage,
        public int $counted,
        public int $expected,
        public ?string $coverage,
        public bool $insufficientData,
    ) {}
}
