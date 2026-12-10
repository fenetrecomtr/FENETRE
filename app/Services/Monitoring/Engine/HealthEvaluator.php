<?php

namespace App\Services\Monitoring\Engine;

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\IncidentResolveReason;
use App\Enums\Monitoring\ProbeOutcome;
use App\Enums\Monitoring\StateReason;
use App\Events\Monitoring\IncidentOpened;
use App\Events\Monitoring\IncidentResolved;
use App\Events\Monitoring\MonitorStateChanged;
use App\Events\Monitoring\TlsExpiryApproaching;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MonitoringIncident;
use App\Models\Monitoring\ProbeResult;
use App\Models\Monitoring\StateChange;
use App\Services\Monitoring\Core\FlapDetector;
use App\Services\Monitoring\Core\StateMachine;
use App\Services\Monitoring\Core\StateResolver;
use App\Services\Monitoring\Core\ThresholdsResolver;
use App\Services\Monitoring\Incidents\IncidentManager;
use App\Services\Monitoring\Maintenance\MaintenanceWindowService;
use App\Services\Monitoring\Probe\ProbeResultDto;
use App\Services\Monitoring\Probe\ProbeScheduler;
use App\Support\Monitoring\MonitorSnapshot;
use App\Support\Monitoring\ResolutionContext;
use App\Support\Monitoring\Thresholds;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * İzleme motorunun kalbi: sinyalleri (denetim sonucu, pasif sinyal, zaman geçişi) izleyicinin durumuna çevirir.
 *
 * Her değerlendirme tek bir veritabanı işleminde, izleyici satırı kilitlenerek yapılır: önce saf `StateMachine`
 * ve `FlapDetector` altta yatan sağlığı ve dalgalanmayı belirler, sonra `StateResolver` görünen durumu seçer;
 * görünen durum değiştiyse `StateChange` yazılır ve olay açılır/çözülür. Olaylar işlem BİTTİKTEN sonra yayınlanır.
 */
class HealthEvaluator
{
    /** Sayaç sütunları `tinyint unsigned` olduğundan üst sınır. */
    private const COUNTER_MAX = 255;

    /** Altta yatan sağlığı açıklayan nedenler (görünen duruma özgü nedenler bunun dışındadır). */
    private const HEALTH_REASONS = [
        StateReason::Healthy, StateReason::SlowResponse, StateReason::IntermittentFailures, StateReason::TlsExpiring,
        StateReason::ConnectionFailed, StateReason::DnsFailed, StateReason::Timeout, StateReason::TlsError,
        StateReason::HttpError, StateReason::KeywordMissing, StateReason::RedirectBlocked, StateReason::BlockedTarget, StateReason::ClientReportedFailure,
    ];

    public function __construct(
        private readonly StateMachine $machine,
        private readonly FlapDetector $flaps,
        private readonly StateResolver $resolver,
        private readonly ThresholdsResolver $thresholds,
        private readonly MaintenanceWindowService $maintenance,
        private readonly IncidentManager $incidents,
        private readonly ProbeScheduler $scheduler,
        private readonly EngineHealth $engine,
    ) {}

    /**
     * Bir denetim sonucunu işler. `$ignored` (global kesinti freni) sonuç kaydedilmez ve hiçbir sayacı etkilemez.
     */
    public function onProbe(InstallationMonitor $monitor, ProbeResultDto $result, bool $ignored = false): ?StateOutcome
    {
        if ($ignored) {
            return null;
        }

        $outcome = $this->publish(DB::transaction(fn (): ?StateOutcome => $this->evaluateProbe($monitor, $result)));

        // Sertifika uyarısı işlem tamamlandıktan sonra yayınlanır (işlem geri alınırsa uyarı üretilmez).
        // Karar, denetim süresince bayatlamış nesneden değil güncel kayıttan verilir (silinmiş/duraklatılmış izleyici uyarı üretmez).
        $current = InstallationMonitor::query()->whereKey($monitor->getKey())->first();
        $warning = $current === null || ! $current->is_enabled ? null : $this->tlsWarning($current, $result, $this->thresholds->for($current), $result->checkedAt);

        if ($warning !== null) {
            TlsExpiryApproaching::dispatch($warning->monitor, $warning->expiresAt, $warning->daysLeft);
        }

        return $outcome;
    }

    /**
     * ERP'den gelen pasif sinyali işler (son görülme, sürüm; pasif izleyicide sağlık kanıtı).
     * `$clientHealthy` heartbeat gövdesindeki `status` bilgisidir: `false` ise (denetimi kapalı izleyicide) durum
     * "yavaşlıyor" + `client_reported_failure` olur, `true` ise önceki istemci bildirimi temizlenir.
     */
    public function onPassiveSignal(InstallationMonitor $monitor, CarbonImmutable $at, ?string $version = null, ?bool $clientHealthy = null): ?StateOutcome
    {
        return $this->publish(DB::transaction(function () use ($monitor, $at, $version, $clientHealthy): ?StateOutcome {
            $locked = $this->lock($monitor);

            if ($locked === null) {
                return null;
            }

            $attributes = [
                'last_passive_at' => $this->later($locked->last_passive_at, $at),
                'last_signal_at' => $this->later($locked->last_signal_at, $at),
            ];

            if ($version !== null && $version !== '') {
                $attributes['reported_version'] = mb_substr($version, 0, 32);
            }

            // Denetimi kapalı izleyicide ilk pasif sinyal "ulaşılabilir"in kanıtıdır.
            if (! $locked->probe_enabled && $locked->health === null) {
                $attributes += ['health' => HealthState::Up, 'state_reason' => StateReason::Healthy];
            }

            if (! $locked->probe_enabled && $clientHealthy === false) {
                $attributes = [...$attributes, 'health' => HealthState::Degraded, 'state_reason' => StateReason::ClientReportedFailure];
            } elseif (! $locked->probe_enabled && $clientHealthy === true && $locked->health === HealthState::Degraded) {
                $attributes = [...$attributes, 'health' => HealthState::Up, 'state_reason' => StateReason::Healthy];
            }

            $locked->forceFill($attributes);

            return $this->settle($locked, $at, $this->thresholds->for($locked), $this->maintenance->isUnderMaintenance($locked, $at));
        }));
    }

    /**
     * Zaman geçişini uygular: bayatlama, bakım penceresine giriş/çıkış, duraklatma. Sinyal gelmese de çalışır.
     */
    public function onTick(InstallationMonitor $monitor, CarbonImmutable $now): ?StateOutcome
    {
        return $this->publish(DB::transaction(function () use ($monitor, $now): ?StateOutcome {
            $locked = $this->lock($monitor);

            if ($locked === null) {
                return null;
            }

            $inMaintenance = $this->maintenance->isUnderMaintenance($locked, $now);

            if ($locked->state === HealthState::Maintenance && ! $inMaintenance) {
                $this->resetAfterMaintenance($locked, $now);
            }

            return $this->settle($locked, $now, $this->thresholds->for($locked), $inMaintenance);
        }));
    }

    private function evaluateProbe(InstallationMonitor $monitor, ProbeResultDto $result): ?StateOutcome
    {
        $locked = $this->lock($monitor);

        // Denetim sürerken izleyici silindi ya da duraklatıldıysa sonuç atılır.
        if ($locked === null || ! $locked->is_enabled) {
            return null;
        }

        $at = $result->checkedAt;
        $thresholds = $this->thresholds->for($locked);
        $inMaintenance = $this->maintenance->isUnderMaintenance($locked, $at);
        $leftMaintenance = $locked->state === HealthState::Maintenance && ! $inMaintenance;

        $history = $leftMaintenance ? [] : $this->recentOutcomes($locked, $thresholds->flapWindow);
        $snapshot = $leftMaintenance
            ? $this->freshSnapshot($locked)
            : $this->snapshotOf($locked, array_slice($history, -Thresholds::RECENT_WINDOW));

        // Bu denetim, önceki sonucun onayı için kısa aralıkla yapıldıysa yeniden denemedir.
        $wasRetry = $result->isRetry || $this->wasConfirmation($locked, $thresholds);
        $transition = $this->machine->apply($snapshot, $result->toObservation($inMaintenance), $thresholds);

        $this->recordResult($locked, $result, $inMaintenance, $wasRetry);

        $attributes = [
            'health' => $transition->to,
            'state_reason' => $transition->reason,
            'consecutive_failures' => min(self::COUNTER_MAX, $transition->consecutiveFailures),
            'consecutive_successes' => min(self::COUNTER_MAX, $transition->consecutiveSuccesses),
            'consecutive_slow' => min(self::COUNTER_MAX, $transition->consecutiveSlow),
            'last_probe_at' => $at,
            'last_signal_at' => $this->later($locked->last_signal_at, $at),
            'last_probe_ok_at' => $result->outcome === ProbeOutcome::Fail ? $locked->last_probe_ok_at : $at,
            'last_latency_ms' => $result->latencyMs,
            'last_http_status' => $result->httpStatus,
            'last_failure_code' => $result->failure,
            'tls_expires_at' => $result->tlsExpiresAt ?? $locked->tls_expires_at,
            'next_probe_at' => $this->scheduler->nextAfterProbe($thresholds, $this->needsConfirmation($locked, $result, $transition->consecutiveFailures, $transition->consecutiveSuccesses, $thresholds), $at),
        ];

        if ($transition->counted) {
            $attributes += $this->flapAttributes($locked, $history, $result, $leftMaintenance, $thresholds, $at);
        }

        $locked->forceFill($attributes);

        return $this->settle($locked, $at, $thresholds, $inMaintenance);
    }

    /**
     * Görünen durumu çözer ve bellekteki izleyiciyi kaydeder; durum değiştiyse geçmiş satırı yazar, olayı
     * açar/çözer. Durum aynı kalıp yalnızca bayatlık "iletişim kayıp"a yükseldiyse de sonuç döner.
     */
    private function settle(InstallationMonitor $monitor, CarbonImmutable $at, Thresholds $thresholds, bool $inMaintenance): ?StateOutcome
    {
        $resolved = $this->resolver->resolve(
            $this->snapshotOf($monitor),
            new ResolutionContext($at, $thresholds, $inMaintenance, $this->engine->isHealthy($at)),
        );

        $reason = $this->refineReason($monitor, $resolved->state, $resolved->reason, $at, $thresholds);
        $previousState = $monitor->state;
        $previousReason = $monitor->getOriginal('state_reason');
        $previousHealth = $monitor->getOriginal('health');
        $changed = $resolved->state !== $previousState;

        $monitor->forceFill(['state_reason' => $reason]);

        if ($changed) {
            $monitor->forceFill(['state' => $resolved->state, 'state_since' => $at]);
        }

        $monitor->save();

        if (! $changed) {
            $lostContact = $resolved->state === HealthState::Stale
                && $reason === StateReason::LostContact
                && $previousReason !== StateReason::LostContact;

            return $lostContact ? new StateOutcome($monitor, $previousState, $resolved->state, $reason, $at, $monitor->openIncident) : null;
        }

        $change = StateChange::query()->create([
            'monitor_id' => $monitor->getKey(),
            'from_state' => $previousState,
            'to_state' => $resolved->state,
            'from_health' => $previousHealth,
            'to_health' => $monitor->health,
            'reason' => $reason,
            'changed_at' => $at,
            'latency_ms' => $monitor->last_latency_ms,
            'http_status' => $monitor->last_http_status,
            'failure_code' => $monitor->last_failure_code,
        ]);

        [$incident, $opened, $resolvedIncident] = $this->syncIncident($monitor, $resolved->state, $reason, $at);

        if ($incident !== null) {
            $change->forceFill(['incident_id' => $incident->getKey()])->save();
        }

        return new StateOutcome($monitor, $previousState, $resolved->state, $reason, $at, $incident ?? $resolvedIncident, $opened, $resolvedIncident);
    }

    /**
     * Çözümleyiciye verilen anlık görüntü. İzleyicide saklanan neden GÖRÜNEN durumun nedeni olabilir (bayat,
     * dalgalı, bakım...); çözümleyicinin ihtiyacı altta yatan sağlığın nedenidir, bu yüzden yalnız sağlık
     * nedenleri geçirilir, yoksa sağlığa uygun varsayılan kullanılır.
     *
     * @param  list<ProbeOutcome>  $recentOutcomes
     */
    private function snapshotOf(InstallationMonitor $monitor, array $recentOutcomes = []): MonitorSnapshot
    {
        $snapshot = MonitorSnapshot::fromMonitor($monitor, $recentOutcomes);

        return new MonitorSnapshot(
            health: $snapshot->health,
            reason: $this->healthReason($snapshot->health, $snapshot->reason),
            consecutiveFailures: $snapshot->consecutiveFailures,
            consecutiveSuccesses: $snapshot->consecutiveSuccesses,
            consecutiveSlow: $snapshot->consecutiveSlow,
            isFlapping: $snapshot->isFlapping,
            isEnabled: $snapshot->isEnabled,
            probeEnabled: $snapshot->probeEnabled,
            lastProbeAt: $snapshot->lastProbeAt,
            lastPassiveAt: $snapshot->lastPassiveAt,
            lastSignalAt: $snapshot->lastSignalAt,
            recentOutcomes: $recentOutcomes,
        );
    }

    /** Altta yatan sağlığın nedeni: saklanan neden bir sağlık nedeniyse o, değilse sağlığın varsayılanı. */
    private function healthReason(?HealthState $health, ?StateReason $stored): ?StateReason
    {
        if ($stored !== null && in_array($stored, self::HEALTH_REASONS, true)) {
            return $stored;
        }

        return match ($health) {
            HealthState::Up => StateReason::Healthy,
            HealthState::Degraded => StateReason::SlowResponse,
            HealthState::Down => StateReason::ConnectionFailed,
            default => null,
        };
    }

    /**
     * Sağlıksız duruma geçişte olay açar (ya da açık olayı kötüleştirir), düzelmede ve duraklatmada çözer.
     * Bakım ve "beklemede" durumları olayı olduğu gibi bırakır.
     *
     * @return array{0: ?MonitoringIncident, 1: bool, 2: ?MonitoringIncident} Aktif olay, yeni mi açıldı, çözülen olay
     */
    private function syncIncident(InstallationMonitor $monitor, HealthState $state, StateReason $reason, CarbonImmutable $at): array
    {
        if ($state->isUnhealthy()) {
            $existing = $this->incidents->activeIncident($monitor);

            return [$this->incidents->open($monitor, $state, $reason, $at), $existing === null, null];
        }

        $resolveReason = match ($state) {
            HealthState::Up => IncidentResolveReason::Recovered,
            HealthState::Paused => IncidentResolveReason::MonitoringDisabled,
            default => null,
        };

        return [null, false, $resolveReason === null ? null : $this->incidents->resolveOpenFor($monitor, $resolveReason, null, $at)];
    }

    /**
     * Kapalı görünen ama pasif sinyali taze olan izleyicide neden "denetim engelleniyor olabilir"dir:
     * kurulum yaşıyor (ERP kontrol ediyor) ama bizim denetimimiz başarısız (güvenlik duvarı/bot koruması).
     */
    private function refineReason(InstallationMonitor $monitor, HealthState $state, StateReason $reason, CarbonImmutable $at, Thresholds $thresholds): StateReason
    {
        $passiveIsFresh = $monitor->last_passive_at !== null
            && $at->getTimestamp() - $monitor->last_passive_at->getTimestamp() <= $thresholds->passiveStaleSeconds();

        return $state === HealthState::Down && $monitor->probe_enabled && $passiveIsFresh
            ? StateReason::ProbeBlockedSuspected
            : $reason;
    }

    /**
     * Dalgalanma sütunları: yeni sonuçla birlikte son pencere değerlendirilir; başlangıç ve bitiş eşikleri ayrıdır.
     *
     * @param  list<ProbeOutcome>  $history  Bu sonuçtan ÖNCEKİ sayılan sonuçlar (eskiden yeniye)
     * @return array<string, mixed>
     */
    private function flapAttributes(InstallationMonitor $monitor, array $history, ProbeResultDto $result, bool $leftMaintenance, Thresholds $thresholds, CarbonImmutable $at): array
    {
        $wasFlapping = $monitor->is_flapping && ! $leftMaintenance;
        $flap = $this->flaps->evaluate($this->flaps->series([...$history, $result->outcome]), $wasFlapping, $thresholds);

        if (! $flap->evaluated) {
            return $leftMaintenance ? ['is_flapping' => false, 'flapping_since' => null, 'flap_score' => 0] : [];
        }

        return [
            'is_flapping' => $flap->isFlapping,
            'flap_score' => $flap->percent,
            'flapping_since' => match (true) {
                $flap->started => $at,
                $flap->isFlapping => $monitor->flapping_since,
                default => null,
            },
        ];
    }

    /** Kapalı onayı ya da düzelme onayı bekleniyorsa sonraki denetim kısa yeniden deneme aralığında yapılır. */
    private function needsConfirmation(InstallationMonitor $monitor, ProbeResultDto $result, int $failures, int $successes, Thresholds $thresholds): bool
    {
        if ($result->outcome === ProbeOutcome::Fail) {
            return $failures > 0 && $failures < $thresholds->downAfterFailures;
        }

        return $monitor->health === HealthState::Down && $successes < $thresholds->upAfterSuccesses;
    }

    /** Bakım bitince: önceki sayaçlar ve sağlık atılır, durum canlı kanıttan yeniden kurulur (bakım sonrası yanlış alarm yok). */
    private function resetAfterMaintenance(InstallationMonitor $monitor, CarbonImmutable $now): void
    {
        $monitor->forceFill([
            'health' => $monitor->probe_enabled ? null : $monitor->health,
            'consecutive_failures' => 0,
            'consecutive_successes' => 0,
            'consecutive_slow' => 0,
            'is_flapping' => false,
            'flapping_since' => null,
            'flap_score' => 0,
            'next_probe_at' => $now,
        ]);
    }

    private function freshSnapshot(InstallationMonitor $monitor): MonitorSnapshot
    {
        return new MonitorSnapshot(
            isEnabled: $monitor->is_enabled,
            probeEnabled: $monitor->probe_enabled,
            lastProbeAt: $monitor->last_probe_at,
            lastPassiveAt: $monitor->last_passive_at,
            lastSignalAt: $monitor->last_signal_at,
        );
    }

    /**
     * Bakım dışında kaydedilmiş son sonuçlar (eskiden yeniye).
     *
     * @return list<ProbeOutcome>
     */
    private function recentOutcomes(InstallationMonitor $monitor, int $limit): array
    {
        return array_values(ProbeResult::query()
            ->where('monitor_id', $monitor->getKey())
            ->where('in_maintenance', false)
            ->orderByDesc('checked_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['id', 'outcome'])
            ->reverse()
            ->map(fn (ProbeResult $row): ProbeOutcome => $row->outcome)
            ->all());
    }

    /** Önceki denetimin sonucu bir onay bekliyordu mu (kapalı onayı ya da düzelme onayı)? */
    private function wasConfirmation(InstallationMonitor $monitor, Thresholds $thresholds): bool
    {
        if ($monitor->health === HealthState::Down) {
            return $monitor->consecutive_successes > 0 && $monitor->consecutive_successes < $thresholds->upAfterSuccesses;
        }

        return $monitor->consecutive_failures > 0 && $monitor->consecutive_failures < $thresholds->downAfterFailures;
    }

    /**
     * Sertifika bitişi `tls_warn_days` içindeyse ve bu sertifika (bitiş tarihi) için henüz uyarılmadıysa uyarı olayını hazırlar.
     * Uyarı izleyici başına sertifika başına tek kez gider; yenilenen sertifika (yeni tarih) yeniden uyarılabilir.
     */
    private function tlsWarning(InstallationMonitor $monitor, ProbeResultDto $result, Thresholds $thresholds, CarbonImmutable $at): ?TlsExpiryApproaching
    {
        $expires = $result->tlsExpiresAt;

        if ($expires === null || $thresholds->tlsWarnDays === 0 || $monitor->notifications_enabled === false) {
            return null;
        }

        $daysLeft = (int) floor($at->diffInDays($expires, false));

        if ($daysLeft > $thresholds->tlsWarnDays) {
            return null;
        }

        $key = 'monitoring:tls-warned:'.$monitor->getKey().':'.$expires->toDateString();

        return Cache::add($key, true, now()->addDays(45)) ? new TlsExpiryApproaching($monitor, $expires, max(0, $daysLeft)) : null;
    }

    private function recordResult(InstallationMonitor $monitor, ProbeResultDto $result, bool $inMaintenance, bool $isRetry = false): void
    {
        ProbeResult::query()->create([
            'monitor_id' => $monitor->getKey(),
            'checked_at' => $result->checkedAt,
            'outcome' => $result->outcome,
            'failure_code' => $result->failure,
            'http_status' => $result->httpStatus,
            'latency_ms' => $result->latencyMs,
            'ttfb_ms' => $result->ttfbMs,
            'dns_ms' => $result->dnsMs,
            'connect_ms' => $result->connectMs,
            'tls_ms' => $result->tlsMs,
            'resolved_ip' => $result->resolvedIp,
            'in_maintenance' => $inMaintenance,
            'is_retry' => $isRetry,
        ]);
    }

    private function lock(InstallationMonitor $monitor): ?InstallationMonitor
    {
        return InstallationMonitor::query()->whereKey($monitor->getKey())->lockForUpdate()->with('installation')->first();
    }

    private function later(?CarbonImmutable $current, CarbonImmutable $candidate): CarbonImmutable
    {
        return $current !== null && $current->greaterThan($candidate) ? $current : $candidate;
    }

    /** Değerlendirme sonucunu işlem dışına, olay olarak yayınlar. */
    private function publish(?StateOutcome $outcome): ?StateOutcome
    {
        if ($outcome === null) {
            return null;
        }

        MonitorStateChanged::dispatch($outcome->monitor, $outcome->from, $outcome->to, $outcome->reason, $outcome->incident, $outcome->at);

        if ($outcome->incidentOpened && $outcome->incident !== null) {
            IncidentOpened::dispatch($outcome->incident);
        }

        if ($outcome->resolvedIncident !== null) {
            IncidentResolved::dispatch($outcome->resolvedIncident);
        }

        return $outcome;
    }
}
