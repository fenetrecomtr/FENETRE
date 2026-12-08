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

    /** Silinen (silinecek) toplam satır sayısı. */
    public function totalRows(): int
    {
        return $this->probeResults + $this->hourlyRollups + $this->dailyRollups + $this->stateChanges;
    }
}
