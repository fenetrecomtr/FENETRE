<?php

namespace App\Support\Monitoring;

/** Dalgalanma değerlendirmesinin sonucu. `evaluated` false ise yeterli sonuç yoktur ve önceki durum korunur. */
final readonly class FlapResult
{
    public function __construct(
        public int $percent,
        public bool $evaluated,
        public bool $isFlapping,
        public bool $started,
        public bool $ended,
    ) {}
}
