<?php

namespace App\Services\Integration\Signals;

use App\Enums\Comms\NotificationEvent;
use App\Models\Monitoring\MonitoringIncident;
use App\Services\Integration\SignalSender;

/**
 * İzleme olayı (incident) açıldı / çözüldü bildirimleri. Durum geçişi bildirimleri (`installation_down` vb.)
 * `MonitoringNotifier` içindedir ve abonelik/bakım kurallarına tabidir; burada yalnız olay yaşam döngüsü yer alır.
 */
final class MonitoringSignals
{
    public function __construct(private readonly SignalSender $sender) {}

    public function incidentOpened(MonitoringIncident $incident): void
    {
        $this->sender->send(NotificationEvent::MonitoringIncidentOpened, $this->context($incident, 'incident-opened-'.$incident->public_id));
    }

    public function incidentResolved(MonitoringIncident $incident): void
    {
        $this->sender->send(NotificationEvent::MonitoringIncidentResolved, $this->context($incident, 'incident-resolved-'.$incident->public_id));
    }

    /** @return array<string, mixed> */
    private function context(MonitoringIncident $incident, string $dedupe): array
    {
        $installation = $incident->monitor?->installation;
        $summary = collect([$incident->peak_state->getLabel(), $incident->root_cause?->getLabel()])->filter()->implode(' - ');

        return [
            'subject' => $installation ?? $incident,
            'dedupe' => $dedupe,
            'data' => [
                'incident.title' => (string) $installation?->label,
                'incident.summary' => $summary,
            ],
        ];
    }
}
