<?php

namespace App\Jobs\Monitoring;

use App\Models\Monitoring\InstallationMonitor;
use App\Services\Monitoring\Engine\MonitorChecker;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/** "Şimdi kontrol et": tek izleyiciyi hemen denetler ve sonucu normal akışla işler. */
class RunSingleProbe implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 60;

    public function __construct(public readonly int $monitorId)
    {
        $this->onQueue((string) config('monitoring.queues.probe'));
    }

    public function handle(MonitorChecker $checker): void
    {
        $monitor = InstallationMonitor::query()->with('installation')->find($this->monitorId);

        if ($monitor !== null && $monitor->is_enabled) {
            $checker->checkNow($monitor);
        }
    }
}
