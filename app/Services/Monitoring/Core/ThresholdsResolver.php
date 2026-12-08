<?php

namespace App\Services\Monitoring\Core;

use App\Models\Monitoring\InstallationMonitor;
use App\Settings\MonitoringSettings;
use App\Support\Monitoring\Thresholds;

/**
 * Eşik kaynağını tek yerde çözer: izleyici geçersiz kılması > panel ayarı > `Thresholds` varsayılanı.
 * Çıkış her zaman doğrulanmış bir `Thresholds`'tur; sınır dışı değer burada istisna olarak yakalanır.
 */
class ThresholdsResolver
{
    public function __construct(private readonly MonitoringSettings $settings) {}

    public function for(?InstallationMonitor $monitor = null): Thresholds
    {
        // `$monitor->alan ?? ayar` ifadesi izleyici null olduğunda da hatasız ayara düşer (isset anlamı).
        $interval = $monitor->probe_interval_seconds ?? $this->settings->probe_interval_seconds;

        return new Thresholds(
            probeIntervalSeconds: $interval,
            retryIntervalSeconds: min($this->settings->retry_interval_seconds, $interval - 1),
            probeTimeoutSeconds: $monitor->probe_timeout_seconds ?? $this->settings->probe_timeout_seconds,
            downAfterFailures: $this->settings->down_after_failures,
            upAfterSuccesses: $this->settings->up_after_successes,
            degradedLatencyMs: $monitor->degraded_latency_ms ?? $this->settings->degraded_latency_ms,
            degradedSlowCount: $this->settings->degraded_slow_count,
            degradedFailureRatioPercent: $this->settings->degraded_failure_ratio_percent,
            tlsWarnDays: $this->settings->tls_warn_days,
            tlsDegradedDays: $this->settings->tls_degraded_days,
            staleProbeMultiplier: $this->settings->stale_probe_multiplier,
            staleAfterMinutes: $monitor->stale_after_minutes ?? $this->settings->stale_after_minutes,
            lostAfterDays: $this->settings->lost_after_days,
            flapWindow: $this->settings->flap_window,
            flapStartPercent: $this->settings->flap_start_percent,
            flapStopPercent: $this->settings->flap_stop_percent,
            flapMinResults: $this->settings->flap_min_results,
            degradedCountsAsDowntime: $this->settings->degraded_counts_as_downtime,
            slaTarget: (string) ($monitor->sla_target ?? $this->settings->default_sla_target),
        );
    }
}
