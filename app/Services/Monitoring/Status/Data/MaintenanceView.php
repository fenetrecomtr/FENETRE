<?php

namespace App\Services\Monitoring\Status\Data;

use Carbon\CarbonImmutable;

/** Halka açık bakım duyurusu: yalnız yöneticinin yazdığı herkese açık mesaj ve zaman aralığı. */
final readonly class MaintenanceView
{
    public function __construct(
        public string $id,
        public string $message,
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public bool $active,
    ) {}
}
