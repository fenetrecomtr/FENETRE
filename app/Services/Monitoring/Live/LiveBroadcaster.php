<?php

namespace App\Services\Monitoring\Live;

use App\Enums\Monitoring\HealthState;
use App\Events\Monitoring\Live\MonitoringLiveEvent;
use App\Events\Monitoring\MonitorStateChanged;
use App\Models\Monitoring\Component;
use App\Models\Monitoring\MonitoringIncident;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * İzleme olaylarını Reverb'e yayınlar. Yayın hattındaki bir arıza (Reverb kapalı, ağ kesintisi) izleme motorunu
 * ya da yöneticinin isteğini bozmaz: hata günlüğe yazılır; panel kendiliğinden yoklamaya düşer.
 */
final class LiveBroadcaster
{
    /** Bir izleyicinin görünen durumu değişti. */
    public function monitorStateChanged(MonitorStateChanged $event): void
    {
        $this->send(new MonitoringLiveEvent(
            kind: 'monitor.state',
            subject: $event->monitor->public_id,
            from: $event->from?->value,
            to: $event->to->value,
            reason: $event->reason->value,
            at: $event->at->toIso8601String(),
            monitorId: $event->monitor->public_id,
        ));
    }

    /** Bir olay açıldı ya da çözüldü. */
    public function incidentChanged(MonitoringIncident $incident, bool $resolved): void
    {
        $monitorId = $incident->monitor?->public_id;

        $this->send(new MonitoringLiveEvent(
            kind: $resolved ? 'incident.resolved' : 'incident.opened',
            subject: $incident->public_id,
            from: null,
            to: $incident->status->value,
            reason: $incident->root_cause?->value,
            at: now()->toIso8601String(),
            monitorId: $monitorId,
        ));
    }

    /** Bir durum sayfası bileşeninin görünen durumu değişti. */
    public function componentChanged(Component $component, HealthState $from): void
    {
        $this->send(new MonitoringLiveEvent(
            kind: 'component.state',
            subject: $component->public_id,
            from: $from->value,
            to: $component->effectiveState()->value,
            reason: null,
            at: now()->toIso8601String(),
        ));
    }

    private function send(MonitoringLiveEvent $event): void
    {
        try {
            event($event);
        } catch (Throwable $exception) {
            Log::warning('Canlı izleme yayını gönderilemedi.', ['kind' => $event->kind, 'error' => $exception->getMessage()]);
        }
    }
}
