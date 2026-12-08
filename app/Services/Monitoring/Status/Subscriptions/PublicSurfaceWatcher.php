<?php

namespace App\Services\Monitoring\Status\Subscriptions;

use App\Enums\Monitoring\IncidentStatus;
use App\Enums\Monitoring\IncidentUpdateKind;
use App\Models\Monitoring\Component;
use App\Models\Monitoring\IncidentUpdate;
use App\Models\Monitoring\MaintenanceWindow;
use App\Models\Monitoring\MonitoringIncident;
use App\Services\Monitoring\Status\StatusCache;
use Illuminate\Support\Facades\Cache;

/**
 * Halka açık yüzeyi etkileyen kayıtların değişimini izler: sayfa önbelleğini geçersiz kılar ve yayımlanan olay,
 * güncelleme ve bakım için abonelere bildirim iş emri verir. Kayıt `MonitoringServiceProvider` içinden yapılır;
 * model sınıflarına dokunulmaz.
 */
final class PublicSurfaceWatcher
{
    public function __construct(
        private readonly StatusCache $cache,
        private readonly SubscriptionService $subscriptions,
    ) {}

    /** Model olaylarına dinleyicileri bağlar. */
    public function register(): void
    {
        MonitoringIncident::saved(fn (MonitoringIncident $incident) => $this->incidentSaved($incident));
        MonitoringIncident::deleted(fn () => $this->cache->bump());

        IncidentUpdate::created(fn (IncidentUpdate $update) => $this->updateCreated($update));

        MaintenanceWindow::saved(fn (MaintenanceWindow $window) => $this->maintenanceSaved($window));
        MaintenanceWindow::deleted(fn () => $this->cache->bump());

        Component::saved(fn () => $this->cache->bump());
        Component::deleted(fn () => $this->cache->bump());
    }

    private function incidentSaved(MonitoringIncident $incident): void
    {
        $this->cache->bump();

        if (! $incident->is_public) {
            return;
        }

        if ($incident->wasChanged('is_public') || $incident->wasRecentlyCreated) {
            $this->notifyOnce(StatusMail::INCIDENT_PUBLISHED, $incident->public_id);
        }

        if ($incident->wasChanged('status') && $incident->status === IncidentStatus::Resolved) {
            $this->notifyOnce(StatusMail::INCIDENT_RESOLVED, $incident->public_id);
        }
    }

    private function updateCreated(IncidentUpdate $update): void
    {
        $this->cache->bump();

        $incident = $update->incident;

        // Çözüm bildirimi olayın kendi geçişiyle gider; boş gövdeli sistem halkaları duyuru değildir.
        if (! $update->is_public || ! $incident?->is_public || $update->kind === IncidentUpdateKind::Resolved || blank($update->getTranslations('body'))) {
            return;
        }

        $this->notifyOnce(StatusMail::INCIDENT_UPDATE, $incident->public_id, $update->getKey());
    }

    private function maintenanceSaved(MaintenanceWindow $window): void
    {
        $this->cache->bump();

        if ($window->is_public && $window->is_active && ($window->wasChanged('is_public') || $window->wasRecentlyCreated)) {
            $this->notifyOnce(StatusMail::MAINTENANCE, $window->public_id);
        }
    }

    /** Aynı bildirim kısa sürede ikinci kez (art arda kayıt) gönderilmesin. */
    private function notifyOnce(string $kind, string $subjectId, ?int $updateId = null): void
    {
        if (Cache::add("monitoring:status:notice:{$kind}:{$subjectId}:{$updateId}", true, now()->addMinutes(10))) {
            $this->subscriptions->notify($kind, $subjectId);
        }
    }
}
