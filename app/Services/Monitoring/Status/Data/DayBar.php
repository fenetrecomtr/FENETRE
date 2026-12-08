<?php

namespace App\Services\Monitoring\Status\Data;

use App\Services\Monitoring\Status\PublicStatus;
use Carbon\CarbonImmutable;

/** 90 günlük çubuğun bir günü; `status` null ise o gün için veri yoktur. */
final readonly class DayBar
{
    public function __construct(
        public CarbonImmutable $day,
        public ?PublicStatus $status,
        public int $downMinutes,
    ) {}
}
