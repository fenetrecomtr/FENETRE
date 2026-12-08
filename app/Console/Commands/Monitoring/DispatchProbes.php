<?php

namespace App\Console\Commands\Monitoring;

use App\Jobs\Monitoring\RunProbeBatch;
use App\Services\Monitoring\Engine\EngineHealth;
use App\Services\Monitoring\Probe\ProbeScheduler;
use App\Settings\MonitoringSettings;
use Illuminate\Console\Command;

/** `monitoring:dispatch-probes`: vadesi gelen izleyicileri seçip kısa gruplar halinde denetim kuyruğuna yazar. */
class DispatchProbes extends Command
{
    protected $signature = 'monitoring:dispatch-probes {--limit=500 : Bir turda en çok kaç izleyici alınsın}';

    protected $description = 'Vadesi gelen izleyicilerin aktif denetimlerini kuyruğa yazar';

    /** Bir kuyruk işine konan izleyici sayısı: en kötü durumda (hepsi zaman aşımı) iş süresini sınırda tutar. */
    private const BATCH_SIZE = 10;

    public function handle(ProbeScheduler $scheduler, MonitoringSettings $settings, EngineHealth $engine): int
    {
        if (! $settings->enabled) {
            return self::SUCCESS;
        }

        $due = $scheduler->claimDue(max(1, (int) $this->option('limit')));
        $batches = $due->pluck('id')->chunk(self::BATCH_SIZE);

        // Tur kimliği = gönderim zamanı; global kesinti freni kararı tüm turun sonuçlarıyla verir.
        $round = now()->getTimestamp();

        foreach ($batches as $ids) {
            RunProbeBatch::dispatch($ids->values()->all(), $round, $due->count());
        }

        if ($due->isNotEmpty()) {
            $engine->markDispatched();
        }

        $this->info(__('monitoring_engine.dispatch.queued', ['monitors' => $due->count(), 'batches' => $batches->count()]));

        return self::SUCCESS;
    }
}
