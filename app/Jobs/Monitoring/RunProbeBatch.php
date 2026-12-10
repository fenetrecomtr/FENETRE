<?php

namespace App\Jobs\Monitoring;

use App\Models\Monitoring\InstallationMonitor;
use App\Services\Monitoring\Engine\EngineHealth;
use App\Services\Monitoring\Engine\ProbeBatchRunner;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Bir grup izleyiciyi denetler. Yeniden deneme mantığı iş mantığıdır (kısa aralıklı ikinci denetim), kuyruk
 * yeniden denemesi değildir: iş bir kez çalışır (`tries = 1`), aksi halde aynı sonuç iki kez sayılırdı.
 * Çok bekleyen (süresi geçmiş) iş atılır; zaten sonraki turda yeniden planlanmıştır.
 */
class RunProbeBatch implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    /** Ana kuyruğun `retry_after` değerinin (90 sn) en az 30 sn altında kalmalıdır; `monitoring.batch_budget_seconds` bunun altındadır. */
    public int $timeout = 60;

    /** Bu süreden (saniye) eski iş çalıştırılmaz. */
    public const EXPIRES_AFTER_SECONDS = 120;

    /**
     * @param  list<int>  $monitorIds
     * @param  int  $dispatchedAt  Tur kimliği (gönderim zamanı)
     * @param  int  $roundSize  Turdaki toplam izleyici sayısı (global kesinti freni için)
     */
    public function __construct(public readonly array $monitorIds, public readonly int $dispatchedAt, public readonly int $roundSize = 0)
    {
        $this->onQueue((string) config('monitoring.queues.probe'));
    }

    public function handle(ProbeBatchRunner $runner, ?EngineHealth $engine = null): void
    {
        $engine ??= app(EngineHealth::class);

        // İşçi nabzı: kuyruk işçisinin yaşadığının kanıtı (EngineHealth::workerHealthy).
        $engine->markWorkerActive();

        if (now()->getTimestamp() - $this->dispatchedAt > self::EXPIRES_AFTER_SECONDS) {
            return;
        }

        $monitors = InstallationMonitor::query()
            ->whereKey($this->monitorIds)
            ->where('is_enabled', true)
            ->where('probe_enabled', true)
            ->with('installation')
            ->get();

        $runner->run($monitors, $this->dispatchedAt, max($this->roundSize, $monitors->count()));
    }
}
