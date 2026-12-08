<?php

namespace App\Support\Monitoring;

/**
 * Olay tabanlı SLA raporu. Süreler saniyedir; yüzdeler ondalık metindir.
 * `allowedDowntimeSeconds`: hedefe göre izin verilen kesinti; `remainingBudgetSeconds` negatifse bütçe aşılmıştır.
 */
final readonly class SlaReport
{
    public function __construct(
        public string $target,
        public ?string $achieved,
        public int $periodSeconds,
        public int $maintenanceSeconds,
        public int $downtimeSeconds,
        public int $allowedDowntimeSeconds,
        public int $remainingBudgetSeconds,
        public bool $met,
    ) {}
}
