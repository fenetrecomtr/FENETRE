<?php

namespace App\Services\Monitoring\Core;

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\ProbeOutcome;
use App\Enums\Monitoring\StateReason;
use App\Support\Monitoring\MonitorSnapshot;
use App\Support\Monitoring\Observation;
use App\Support\Monitoring\Thresholds;
use App\Support\Monitoring\Transition;

/**
 * Altta yatan sağlığın (up / degraded / down) saf geçiş fonksiyonu: veritabanı ve saat bilmez.
 *
 * Kurallar (asimetrik histerezis):
 *  - Kapanmak için art arda `down_after_failures` başarısızlık gerekir; tek hata durumu değiştirmez.
 *  - Açılmak için art arda `up_after_successes` başarılı yanıt gerekir (yavaş yanıt da yanıttır).
 *  - Yavaşlayan: art arda `degraded_slow_count` yavaş yanıt, son 10 sonuçta eşik kadar aralıklı hata
 *    veya sertifikanın `tls_degraded_days` içinde bitmesi.
 *  - Yavaşlayandan çıkış: son 3 sonuç iyi, gecikme eşiğin %80'inin altında, aralıklı hata eşiğin altında, sertifika iyi.
 *  - Bakımda alınan veya yok sayılan (küresel kesinti freni) gözlemler hiçbir şeyi değiştirmez.
 */
class StateMachine
{
    public function apply(MonitorSnapshot $snapshot, Observation $observation, Thresholds $thresholds): Transition
    {
        if (! $observation->isCounted()) {
            return $this->unchanged($snapshot, counted: false);
        }

        $isFail = $observation->outcome === ProbeOutcome::Fail;
        $isSlow = $observation->outcome === ProbeOutcome::Slow;

        $failures = $isFail ? $snapshot->consecutiveFailures + 1 : 0;
        $successes = $isFail ? 0 : $snapshot->consecutiveSuccesses + 1;
        $slow = $isSlow ? $snapshot->consecutiveSlow + 1 : 0;

        $recent = $this->recentWindow($snapshot, $observation);
        $recentFailures = count(array_filter($recent, fn (ProbeOutcome $outcome): bool => $outcome === ProbeOutcome::Fail));

        $previous = $snapshot->health;

        if ($isFail && $failures >= $thresholds->downAfterFailures) {
            [$health, $reason] = [HealthState::Down, $observation->failureOrUnknown()->stateReason()];
        } elseif ($previous === HealthState::Down) {
            [$health, $reason] = $isFail || $successes < $thresholds->upAfterSuccesses
                ? [HealthState::Down, $snapshot->reason ?? StateReason::ConnectionFailed]
                : $this->afterRecovery($observation, $thresholds);
        } elseif ($isFail) {
            [$health, $reason] = $this->afterFailure($snapshot, $recentFailures, $thresholds);
        } else {
            [$health, $reason] = $this->afterSuccess($snapshot, $observation, $recent, $slow, $recentFailures, $thresholds);
        }

        return new Transition(
            from: $previous,
            to: $health,
            reason: $reason,
            consecutiveFailures: $failures,
            consecutiveSuccesses: $successes,
            consecutiveSlow: $slow,
            counted: true,
        );
    }

    /**
     * Yeni sağlık yok: ilk başarısızlıklarda `null` kalır (değerlendirme bekleniyor), aralıklı hata
     * eşiğine ulaşan sağlıklı izleyici yavaşlayana düşer, aksi halde önceki sağlık korunur.
     *
     * @return array{0: ?HealthState, 1: StateReason}
     */
    private function afterFailure(MonitorSnapshot $snapshot, int $recentFailures, Thresholds $thresholds): array
    {
        if ($snapshot->health === null) {
            return [null, StateReason::AwaitingFirstCheck];
        }

        if ($recentFailures >= $thresholds->intermittentFailureCount()) {
            return [HealthState::Degraded, StateReason::IntermittentFailures];
        }

        return [$snapshot->health, $snapshot->reason ?? StateReason::Healthy];
    }

    /**
     * Başarılı (ok/slow) yanıt sonrası up/degraded kararı.
     *
     * @param  list<ProbeOutcome>  $recent
     * @return array{0: HealthState, 1: StateReason}
     */
    private function afterSuccess(MonitorSnapshot $snapshot, Observation $observation, array $recent, int $slow, int $recentFailures, Thresholds $thresholds): array
    {
        $degradeReason = $this->degradeReason($observation, $slow, $recentFailures, $thresholds);

        if ($snapshot->health !== HealthState::Degraded) {
            return $degradeReason === null
                ? [HealthState::Up, StateReason::Healthy]
                : [HealthState::Degraded, $degradeReason];
        }

        // Yavaşlayandan çıkış: yalnız histerezis koşulları birlikte sağlanınca.
        if ($degradeReason === null && $this->hasRecovered($observation, $recent, $recentFailures, $thresholds)) {
            return [HealthState::Up, StateReason::Healthy];
        }

        return [HealthState::Degraded, $degradeReason ?? $snapshot->reason ?? StateReason::SlowResponse];
    }

    /**
     * Kapalıdan düzelme: yavaş yanıt veya sorunlu sertifika "yavaşlayan"a, aksi halde "çalışıyor"a götürür.
     *
     * @return array{0: HealthState, 1: StateReason}
     */
    private function afterRecovery(Observation $observation, Thresholds $thresholds): array
    {
        if ($this->tlsExpiring($observation, $thresholds)) {
            return [HealthState::Degraded, StateReason::TlsExpiring];
        }

        if ($observation->outcome === ProbeOutcome::Slow) {
            return [HealthState::Degraded, StateReason::SlowResponse];
        }

        return [HealthState::Up, StateReason::Healthy];
    }

    private function degradeReason(Observation $observation, int $slow, int $recentFailures, Thresholds $thresholds): ?StateReason
    {
        return match (true) {
            $slow >= $thresholds->degradedSlowCount => StateReason::SlowResponse,
            $recentFailures >= $thresholds->intermittentFailureCount() => StateReason::IntermittentFailures,
            $this->tlsExpiring($observation, $thresholds) => StateReason::TlsExpiring,
            default => null,
        };
    }

    /** @param list<ProbeOutcome> $recent */
    private function hasRecovered(Observation $observation, array $recent, int $recentFailures, Thresholds $thresholds): bool
    {
        $lastResults = array_slice($recent, -Thresholds::RECOVERY_SUCCESSES);

        if (count($lastResults) < Thresholds::RECOVERY_SUCCESSES) {
            return false;
        }

        foreach ($lastResults as $outcome) {
            if ($outcome !== ProbeOutcome::Ok) {
                return false;
            }
        }

        $latencyLimit = $thresholds->degradedLatencyMs * Thresholds::RECOVERY_LATENCY_PERCENT;

        return ($observation->latencyMs === null || $observation->latencyMs * 100 <= $latencyLimit)
            && $recentFailures < $thresholds->intermittentFailureCount();
    }

    private function tlsExpiring(Observation $observation, Thresholds $thresholds): bool
    {
        return $observation->tlsExpiresAt !== null
            && $observation->tlsExpiresAt->lessThanOrEqualTo($observation->at->addDays($thresholds->tlsDegradedDays));
    }

    /**
     * Önceki sonuçlar + bu gözlem, en çok `RECENT_WINDOW` adet.
     *
     * @return list<ProbeOutcome>
     */
    private function recentWindow(MonitorSnapshot $snapshot, Observation $observation): array
    {
        $recent = [...$snapshot->recentOutcomes, $observation->outcome];

        return array_slice($recent, -Thresholds::RECENT_WINDOW);
    }

    private function unchanged(MonitorSnapshot $snapshot, bool $counted): Transition
    {
        return new Transition(
            from: $snapshot->health,
            to: $snapshot->health,
            reason: $snapshot->reason ?? StateReason::AwaitingFirstCheck,
            consecutiveFailures: $snapshot->consecutiveFailures,
            consecutiveSuccesses: $snapshot->consecutiveSuccesses,
            consecutiveSlow: $snapshot->consecutiveSlow,
            counted: $counted,
        );
    }
}
