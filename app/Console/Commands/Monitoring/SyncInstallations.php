<?php

namespace App\Console\Commands\Monitoring;

use App\Services\Monitoring\Engine\MonitorProvisioner;
use Illuminate\Console\Command;

/** `monitoring:sync-installations`: izleyicisi olmayan kurulumlara izleyici ekler (yedekten dönüş, geçiş). */
class SyncInstallations extends Command
{
    protected $signature = 'monitoring:sync-installations';

    protected $description = 'İzleyicisi olmayan kurulumlar için izleyici oluşturur';

    public function handle(MonitorProvisioner $provisioner): int
    {
        $this->info(__('monitoring_engine.sync.done', ['count' => $provisioner->syncAll()]));

        return self::SUCCESS;
    }
}
