<?php

namespace App\Services\Monitoring\Live;

use App\Events\Monitoring\IncidentOpened;
use App\Events\Monitoring\IncidentResolved;
use App\Events\Monitoring\MonitorStateChanged;
use Illuminate\Events\Dispatcher;

/** Motorun durum ve olay olaylarını canlı yayına bağlar. */
final class LiveEventSubscriber
{
    public function __construct(private readonly LiveBroadcaster $broadcaster) {}

    public function stateChanged(MonitorStateChanged $event): void
    {
        $this->broadcaster->monitorStateChanged($event);
    }

    public function incidentOpened(IncidentOpened $event): void
    {
        $this->broadcaster->incidentChanged($event->incident, resolved: false);
    }

    public function incidentResolved(IncidentResolved $event): void
    {
        $this->broadcaster->incidentChanged($event->incident, resolved: true);
    }

    /** @return array<class-string, string> */
    public function subscribe(Dispatcher $events): array
    {
        return [
            MonitorStateChanged::class => 'stateChanged',
            IncidentOpened::class => 'incidentOpened',
            IncidentResolved::class => 'incidentResolved',
        ];
    }
}
