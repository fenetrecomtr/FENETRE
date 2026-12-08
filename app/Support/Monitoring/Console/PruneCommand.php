<?php

namespace App\Support\Monitoring\Console;

use App\Services\Monitoring\Retention\RetentionPruner;
use Illuminate\Console\Command;

/** `monitoring:prune`: saklama süresi dolan izleme verisini özetleyip temizler. */
class PruneCommand extends Command
{
    protected $signature = 'monitoring:prune {--dry-run : Hiçbir şey yazmadan ve silmeden yalnızca sayıları raporla}';

    protected $description = 'Saklama süresi dolan izleme verisini önce özetleyip sonra siler (ham sonuçlar, saatlik/günlük özetler, durum değişimleri)';

    public function handle(RetentionPruner $pruner): int
    {
        $report = $pruner->run((bool) $this->option('dry-run'));

        $this->table(
            ['Kalem', $report->dryRun ? 'Silinecek' : 'Silinen'],
            [
                ['monitoring_probe_results', $report->probeResults],
                ['monitoring_rollups (hour)', $report->hourlyRollups],
                ['monitoring_rollups (day)', $report->dailyRollups],
                ['monitoring_state_changes', $report->stateChanges],
            ],
        );
        $this->line("Silmeden önce özetlenen: {$report->rolledHours} saat, {$report->rolledDays} gün.");

        return self::SUCCESS;
    }
}
