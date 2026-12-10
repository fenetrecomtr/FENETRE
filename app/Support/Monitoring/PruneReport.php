<?php

namespace App\Support\Monitoring;

/** Saklama temizliğinin sonucu: özetlenen dilim sayıları ve tablo başına silinen (kuru çalıştırmada silinecek) satırlar. */
final readonly class PruneReport
{
    public function __construct(
        public bool $dryRun,
        public int $rolledHours,
        public int $rolledDays,
        public int $probeResults,
        public int $hourlyRollups,
        public int $dailyRollups,
        public int $stateChanges,
    ) {}
}
