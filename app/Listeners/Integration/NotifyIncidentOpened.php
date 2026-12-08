<?php

namespace App\Listeners\Integration;

use App\Events\Monitoring\IncidentOpened;
use App\Services\Integration\Signals\MonitoringSignals;

/** İzleme olayı açılınca olay yaşam döngüsü bildirimini gönderir. */
final class NotifyIncidentOpened
{
    public function __construct(private readonly MonitoringSignals $signals) {}

    public function handle(IncidentOpened $event): void
    {
        $this->signals->incidentOpened($event->incident);
    }
}
