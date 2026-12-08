<?php

namespace App\Listeners\Integration;

use App\Events\Monitoring\IncidentResolved;
use App\Services\Integration\Signals\MonitoringSignals;

/** İzleme olayı çözülünce olay yaşam döngüsü bildirimini gönderir. */
final class NotifyIncidentResolved
{
    public function __construct(private readonly MonitoringSignals $signals) {}

    public function handle(IncidentResolved $event): void
    {
        $this->signals->incidentResolved($event->incident);
    }
}
