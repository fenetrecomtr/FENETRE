<?php

namespace App\Listeners\Integration;

use App\Services\Integration\Signals\LicenseSignals;
use App\Services\Licensing\Events\LicenseModuleRequested;

/** ERP kurulumunun yeni modül talebini yöneticilere bildirir (olay yalnız yeni talepte yayılır, tekrar sayacında değil). */
final class NotifyLicenseModuleRequested
{
    public function __construct(private readonly LicenseSignals $signals) {}

    public function handle(LicenseModuleRequested $event): void
    {
        $this->signals->moduleRequested($event->request);
    }
}
