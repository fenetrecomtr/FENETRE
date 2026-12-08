<?php

namespace App\Services\Monitoring\Status\Data;

use App\Services\Monitoring\Status\PublicStatus;
use Carbon\CarbonImmutable;

/**
 * Halka açık olay. Başlık, etkilenen kurulumdan değil yalnız etki düzeyinden türeyen genel bir metindir;
 * kurulum, müşteri, alan adı ya da iç neden alanı bu sınıfta YOKTUR.
 */
final readonly class IncidentView
{
    /** @param  list<IncidentUpdateView>  $updates  En yeniden eskiye */
    public function __construct(
        public string $id,
        public string $title,
        public string $stage,
        public string $stageLabel,
        public PublicStatus $impact,
        public CarbonImmutable $startedAt,
        public ?CarbonImmutable $resolvedAt,
        public array $updates,
    ) {}

    public function isActive(): bool
    {
        return $this->resolvedAt === null;
    }
}
