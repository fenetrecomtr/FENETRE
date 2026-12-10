<?php

namespace App\Services\Ops\Health\Checks;

use App\Services\Ops\Health\HealthCheck;
use App\Services\Ops\Health\HealthCheckKey;
use App\Services\Ops\Health\HealthResult;
use App\Services\Ops\Health\SchedulerHeartbeat;

/** Zamanlayıcı canlılığı: dakikalık nabız 3 dakikadan eskiyse kritik. */
final class SchedulerCheck implements HealthCheck
{
    private const WARNING_AGE = 120;

    /** Kritik eşik (sn); çeviri metni de bu değerden dakika olarak türetilir (`HealthCheckResult::message`). */
    public const CRITICAL_AGE = 180;

    public function __construct(private readonly SchedulerHeartbeat $heartbeat) {}

    public function key(): HealthCheckKey
    {
        return HealthCheckKey::Scheduler;
    }

    public function run(): HealthResult
    {
        $last = $this->heartbeat->lastBeat();

        if ($last === null) {
            return HealthResult::critical('never_ran');
        }

        $age = max(0, now()->getTimestamp() - $last);
        $metrics = ['last_run_age_seconds' => $age];

        return match (true) {
            $age > self::CRITICAL_AGE => HealthResult::critical('stalled', $metrics),
            $age > self::WARNING_AGE => HealthResult::warning('late', $metrics),
            default => HealthResult::ok('ok', $metrics),
        };
    }
}
