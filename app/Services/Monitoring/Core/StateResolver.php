<?php

namespace App\Services\Monitoring\Core;

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\StateReason;
use App\Support\Monitoring\MonitorSnapshot;
use App\Support\Monitoring\ResolutionContext;
use App\Support\Monitoring\ResolvedState;
use Carbon\CarbonImmutable;

/**
 * Görünen durumu belirler. Öncelik (yukarıdan aşağıya ilk eşleşen):
 * duraklatıldı > bakımda > beklemede > bayat > dalgalı > kapalı > yavaşlayan > çalışıyor.
 *
 * Bilgi yokluğu hata sayılmaz: sinyal yoksa "kapalı" denmez (beklemede/bayat). İzleme motoru kendisi
 * durmuşsa bayatlık hesaplanmaz; aksi halde tüm kurulumlar kendi hatamız yüzünden bayat görünürdü.
 */
class StateResolver
{
    public function resolve(MonitorSnapshot $snapshot, ResolutionContext $context): ResolvedState
    {
        if (! $snapshot->isEnabled) {
            return new ResolvedState(HealthState::Paused, StateReason::Paused);
        }

        if ($context->inMaintenance) {
            return new ResolvedState(HealthState::Maintenance, StateReason::Maintenance);
        }

        $health = $this->effectiveHealth($snapshot);

        if ($snapshot->lastSignalAt === null || $health === null) {
            return new ResolvedState(HealthState::Pending, StateReason::AwaitingFirstCheck);
        }

        if ($context->engineHealthy && ($stale = $this->staleReason($snapshot, $context)) !== null) {
            return new ResolvedState(HealthState::Stale, $stale);
        }

        if ($snapshot->isFlapping) {
            return new ResolvedState(HealthState::Flapping, StateReason::Flapping);
        }

        return new ResolvedState($health, $snapshot->reason ?? StateReason::Healthy);
    }

    /**
     * Sinyal bayatsa nedeni (`no_signal` veya `lost_contact`), taze ise null.
     *
     * Probe açık izleyicide ölçüt son denetimdir (pasif sinyal motor ölümünü maskelemez); yalnız pasif
     * izleyicide son pasif sinyal.
     */
    public function staleReason(MonitorSnapshot $snapshot, ResolutionContext $context): ?StateReason
    {
        $thresholds = $context->thresholds;

        if ($snapshot->probeEnabled) {
            $reference = $snapshot->lastProbeAt ?? $snapshot->lastSignalAt;
            $limit = $thresholds->probeStaleSeconds();
        } else {
            $reference = $snapshot->lastPassiveAt ?? $snapshot->lastSignalAt;
            $limit = $thresholds->passiveStaleSeconds();
        }

        if (! $reference instanceof CarbonImmutable) {
            return null;
        }

        $silentSeconds = $context->now->getTimestamp() - $reference->getTimestamp();

        if ($silentSeconds <= $limit) {
            return null;
        }

        return $silentSeconds >= $thresholds->lostAfterDays * 86400 ? StateReason::LostContact : StateReason::NoSignal;
    }

    /** Hiç denetim yapılmayan ama pasif sinyal alan izleyici sağlıklı sayılır; aksi halde kayıtlı sağlık. */
    private function effectiveHealth(MonitorSnapshot $snapshot): ?HealthState
    {
        if ($snapshot->health !== null) {
            return $snapshot->health;
        }

        return ! $snapshot->probeEnabled && $snapshot->lastPassiveAt !== null ? HealthState::Up : null;
    }
}
