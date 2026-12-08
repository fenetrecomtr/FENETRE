<?php

namespace App\Services\Monitoring\Engine;

use App\Enums\Monitoring\HealthState;
use App\Models\Monitoring\InstallationMonitor;
use App\Services\Monitoring\Core\StateResolver;
use App\Services\Monitoring\Core\ThresholdsResolver;
use App\Services\Monitoring\Maintenance\MaintenanceWindowService;
use App\Support\Monitoring\MonitorSnapshot;
use App\Support\Monitoring\ResolutionContext;
use Carbon\CarbonImmutable;

/**
 * Zaman geçişi taraması (`monitoring:evaluate`, dakikada bir): sinyali eskiyen izleyiciyi bayata, bakım
 * penceresine girip çıkanı ilgili duruma ve duraklatılanı duraklatılmışa taşır.
 *
 * Maliyetli kilitli değerlendirme yalnız görünen durumun değişeceği izleyicilerde çalışır; diğerleri
 * bellekte karşılaştırılıp atlanır. Motor nabzı bozuksa bayatlık hesaplanmaz (EngineHealth).
 */
class StaleDetector
{
    private const CHUNK = 200;

    public function __construct(
        private readonly StateResolver $resolver,
        private readonly ThresholdsResolver $thresholds,
        private readonly MaintenanceWindowService $maintenance,
        private readonly HealthEvaluator $evaluator,
        private readonly EngineHealth $engine,
    ) {}

    /** @return int Durumu değişen izleyici sayısı */
    public function sweep(?CarbonImmutable $now = null): int
    {
        $now ??= CarbonImmutable::now();
        $engineHealthy = $this->engine->isHealthy($now);
        // Sürmekte olan bakımlar turda bir kez yüklenir; izleyici başına pencere sorgusu atılmaz.
        $active = $this->maintenance->activeOccurrences($now);
        $changed = 0;

        InstallationMonitor::query()->chunkById(self::CHUNK, function ($monitors) use ($now, $engineHealthy, $active, &$changed): void {
            foreach ($monitors as $monitor) {
                $inMaintenance = $active->isNotEmpty() && $this->maintenance->isCoveredBy($active, $monitor);
                $resolved = $this->resolver->resolve(
                    MonitorSnapshot::fromMonitor($monitor),
                    new ResolutionContext($now, $this->thresholds->for($monitor), $inMaintenance, $engineHealthy),
                );

                $leavingMaintenance = $monitor->state === HealthState::Maintenance && ! $inMaintenance;

                $stateChanges = $resolved->state !== $monitor->state;
                $lostContactEscalates = $resolved->state === HealthState::Stale && $resolved->reason !== $monitor->state_reason;

                if ($stateChanges || $lostContactEscalates || $leavingMaintenance) {
                    $changed += $this->evaluator->onTick($monitor, $now) !== null ? 1 : 0;
                }
            }
        });

        return $changed;
    }
}
