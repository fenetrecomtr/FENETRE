<?php

namespace App\Listeners\Monitoring;

use App\Models\Installation;
use App\Services\Monitoring\Engine\MonitorProvisioner;

/**
 * Kurulumun yaşam döngüsünü izleyiciye yansıtır: her kurulumun tam bir izleyicisi vardır.
 * Oluşturma izleyiciyi açar, alan adı değişimi hedefi yeniler, silme/geri alma izleyiciyi izler.
 */
class InstallationObserver
{
    public function __construct(private readonly MonitorProvisioner $provisioner) {}

    /**
     * Yeni kurulumun izleyicisini hemen açar. Kapalıysa (`monitoring.provision_on_create`) izleyici ilk pasif
     * sinyalde, panel sihirbazında ya da `monitoring:sync-installations` turunda (5 dakikada bir) oluşur.
     */
    public function created(Installation $installation): void
    {
        if (config('monitoring.provision_on_create', true)) {
            $this->provisioner->ensureFor($installation, reviveDeleted: false);
        }
    }

    public function updated(Installation $installation): void
    {
        if ($installation->wasChanged('domain')) {
            $this->provisioner->syncProbeUrl($installation);
        }
    }

    public function deleted(Installation $installation): void
    {
        $this->provisioner->remove($installation);
    }

    public function restored(Installation $installation): void
    {
        $this->provisioner->restore($installation);
    }
}
