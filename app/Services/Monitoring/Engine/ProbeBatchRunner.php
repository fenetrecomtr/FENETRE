<?php

namespace App\Services\Monitoring\Engine;

use App\Models\Monitoring\InstallationMonitor;
use App\Services\Monitoring\Core\ThresholdsResolver;
use App\Services\Monitoring\Probe\ProbeException;
use App\Services\Monitoring\Probe\ProbeResultDto;
use App\Services\Monitoring\Probe\ProbeRunner;
use App\Services\Monitoring\Probe\ProbeTargetResolver;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Bir grup izleyiciyi denetler: her biri için hedefi çözer, denetimi yapar; tüm tur bitince global kesinti
 * frenini değerlendirip sonuçları `HealthEvaluator`'a verir. Fren aktifse sonuçlar yok sayılır.
 *
 * İzleyiciler grup içinde sırayla denetlenir; eşzamanlılık kuyruk işçileri arasındaki gruplardan gelir (aynı
 * alan adına aynı anda en çok bir istek gider). Grup, `monitoring.batch_budget_seconds` bütçesini aşarsa kalanlar ertelenir.
 */
class ProbeBatchRunner
{
    public function __construct(
        private readonly ProbeTargetResolver $targets,
        private readonly ProbeRunner $runner,
        private readonly ThresholdsResolver $thresholds,
        private readonly GlobalOutageGuard $guard,
        private readonly HealthEvaluator $evaluator,
    ) {}

    /**
     * @param  Collection<int, InstallationMonitor>  $monitors
     * @param  int|null  $round  Tur kimliği; verilirse global kesinti freni tüm turun birikmiş sonuçlarıyla karar verir
     * @param  int  $roundSize  Turdaki toplam izleyici sayısı (tur kimliğiyle birlikte)
     * @return int Değerlendirmeye alınan sonuç sayısı (fren aktifse 0)
     */
    public function run(Collection $monitors, ?int $round = null, int $roundSize = 0): int
    {
        $results = [];
        $deferred = 0;
        $deadline = microtime(true) + max(0, (int) config('monitoring.batch_budget_seconds', 90));

        foreach ($monitors as $monitor) {
            // Bütçe aşıldıysa kalan izleyiciler hemen bir sonraki tura bırakılır: iş zaman aşımıyla öldürülürse
            // tamamlanmış denetimler kaybolurdu.
            if (microtime(true) > $deadline) {
                $this->deferToNextRound($monitor);
                $deferred++;

                continue;
            }

            $results[] = [$monitor, $this->probe($monitor)];
        }

        $outcomes = array_map(fn (array $pair): ProbeResultDto => $pair[1], $results);
        $ignored = $round === null
            ? $this->guard->shouldIgnore($outcomes)
            : $this->guard->shouldIgnoreRound($round, $outcomes, max($roundSize, count($outcomes)), $deferred);

        foreach ($results as [$monitor, $result]) {
            $this->evaluator->onProbe($monitor, $result, $ignored);
        }

        return $ignored ? 0 : count($results);
    }

    private function deferToNextRound(InstallationMonitor $monitor): void
    {
        $monitor->forceFill(['next_probe_at' => CarbonImmutable::now()])->saveQuietly();
    }

    /** Tek izleyici için denetimi yapar; hedef çözülemezse hedefe hiç gitmeden başarısız sonuç üretir. */
    public function probe(InstallationMonitor $monitor, bool $refreshTls = false): ProbeResultDto
    {
        $thresholds = $this->thresholds->for($monitor);

        try {
            $target = $this->targets->for($monitor, $thresholds);
        } catch (ProbeException $exception) {
            return ProbeResultDto::failed($exception->failure, CarbonImmutable::now());
        }

        return $this->runner->run($target, $thresholds, refreshTls: $refreshTls);
    }
}
