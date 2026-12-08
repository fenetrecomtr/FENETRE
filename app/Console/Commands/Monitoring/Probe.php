<?php

namespace App\Console\Commands\Monitoring;

use App\Jobs\Monitoring\RunSingleProbe;
use App\Models\Monitoring\InstallationMonitor;
use App\Services\Monitoring\Engine\MonitorChecker;
use Illuminate\Console\Command;

/** `monitoring:probe {monitor}`: tek izleyiciyi hemen (`--sync`) ya da kuyruk üzerinden denetler. */
class Probe extends Command
{
    protected $signature = 'monitoring:probe {monitor : İzleyicinin public_id değeri} {--sync : Kuyruğa yazmadan şimdi çalıştır ve sonucu göster}';

    protected $description = 'Bir izleyiciyi hemen denetler';

    public function handle(MonitorChecker $checker): int
    {
        $monitor = InstallationMonitor::query()->where('public_id', (string) $this->argument('monitor'))->with('installation')->first();

        if ($monitor === null) {
            $this->error(__('monitoring_engine.probe.not_found'));

            return self::FAILURE;
        }

        if (! $this->option('sync')) {
            RunSingleProbe::dispatch($monitor->getKey());
            $this->info(__('monitoring_engine.probe.queued'));

            return self::SUCCESS;
        }

        $result = $checker->checkNow($monitor);

        $this->line(__('monitoring_engine.probe.result', [
            'domain' => $monitor->installation->domain ?? '-',
            'outcome' => $result->outcome->getLabel(),
            'latency' => $result->latencyMs ?? '-',
        ]));

        return $result->outcome->isReachable() ? self::SUCCESS : self::FAILURE;
    }
}
