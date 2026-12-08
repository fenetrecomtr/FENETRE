<?php

namespace App\Listeners\Monitoring;

use App\Events\Monitoring\GlobalOutageSuspected;
use App\Events\Monitoring\MonitoringEngineStopped;
use App\Events\Monitoring\TlsExpiryApproaching;
use App\Services\Monitoring\Engine\CriticalAlertNotifier;
use Illuminate\Events\Dispatcher;

/** Kritik izleme olaylarını (toplu kesinti şüphesi, motor durdu, sertifika bitişi) yönetici bildirimine çevirir. */
class NotifyCriticalAlerts
{
    public function __construct(private readonly CriticalAlertNotifier $notifier) {}

    public function onOutage(GlobalOutageSuspected $event): void
    {
        $this->notifier->outageSuspected($event);
    }

    public function onEngineStopped(MonitoringEngineStopped $event): void
    {
        $this->notifier->engineStopped($event);
    }

    public function onTlsExpiring(TlsExpiryApproaching $event): void
    {
        $this->notifier->tlsExpiring($event);
    }

    /** @return array<class-string, string> */
    public function subscribe(Dispatcher $events): array
    {
        return [
            GlobalOutageSuspected::class => 'onOutage',
            MonitoringEngineStopped::class => 'onEngineStopped',
            TlsExpiryApproaching::class => 'onTlsExpiring',
        ];
    }
}
