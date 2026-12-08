<?php

namespace App\Support\Monitoring;

use App\Models\Monitoring\MaintenanceWindow;
use Carbon\CarbonImmutable;

/** Bir bakım penceresinin tek bir gerçekleşmesi: tek seferlik pencerede pencerenin kendisi, tekrarlayanda bir tekrar. */
final readonly class MaintenanceOccurrence
{
    public function __construct(
        public MaintenanceWindow $window,
        public CarbonImmutable $start,
        public CarbonImmutable $end,
    ) {}

    public function isActiveAt(CarbonImmutable $moment): bool
    {
        return $moment->greaterThanOrEqualTo($this->start) && $moment->lessThan($this->end);
    }

    public function interval(): TimeInterval
    {
        return new TimeInterval($this->start, $this->end);
    }
}
