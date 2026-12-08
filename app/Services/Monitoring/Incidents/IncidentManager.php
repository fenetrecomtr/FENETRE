<?php

namespace App\Services\Monitoring\Incidents;

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\IncidentResolveReason;
use App\Enums\Monitoring\IncidentStatus;
use App\Enums\Monitoring\IncidentType;
use App\Enums\Monitoring\IncidentUpdateKind;
use App\Enums\Monitoring\StateReason;
use App\Models\Monitoring\Component;
use App\Models\Monitoring\IncidentUpdate;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MonitoringIncident;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Olay yaşam döngüsü: aç -> kötüleştir -> kabul et -> çöz, ayrıca güncelleme zinciri.
 *
 * Bir izleyicinin aynı anda en çok bir çözülmemiş olayı vardır (veritabanı `open_key` unique ile de garanti
 * eder). Olay açıkken kötüleşme yeni olay açmaz, olayın en kötü durumunu (`peak_state`) yükseltir; olay
 * yalnız izleyici düzelince (ya da el ile/kurulum silinince) kapanır. Her işlem izleyici satırını kilitleyerek
 * eşzamanlı yazımlara karşı tutarlıdır.
 */
class IncidentManager
{
    /**
     * Sağlıksız bir duruma onaylı geçişte olay açar; izleyicinin açık olayı varsa onu kötüleştirip döndürür.
     */
    public function open(
        InstallationMonitor $monitor,
        HealthState $state,
        ?StateReason $reason = null,
        ?CarbonImmutable $at = null,
    ): MonitoringIncident {
        return DB::transaction(function () use ($monitor, $state, $reason, $at): MonitoringIncident {
            $this->lock($monitor);

            $existing = $this->activeIncident($monitor);

            if ($existing !== null) {
                return $this->escalate($existing, $state);
            }

            return $this->create($monitor, IncidentType::fromState($state), $state, $reason, $at ?? now()->toImmutable());
        });
    }

    /** Daha kötü bir duruma geçildiyse olayın en kötü durumunu yükseltir; iyileşme olayı değiştirmez. */
    public function escalate(MonitoringIncident $incident, HealthState $state): MonitoringIncident
    {
        if ($incident->isActive() && $state->severityRank() > $incident->peak_state->severityRank()) {
            $incident->forceFill(['peak_state' => $state])->save();
        }

        return $incident;
    }

    /** Olayı kabul eder (hatırlatmalar durur). Zaten kabul edilmişse değiştirmez; çözülmüşse hata verir. */
    public function acknowledge(MonitoringIncident $incident, ?User $by = null, ?CarbonImmutable $at = null): MonitoringIncident
    {
        // Kilit + yenileme: bayat nesneyle çözülmüş olay "kabul edildi"ye çevrilemez (çözüm ile yarış).
        return DB::transaction(function () use ($incident, $by, $at): MonitoringIncident {
            $monitor = $incident->monitor()->withTrashed()->first();

            if ($monitor !== null) {
                $this->lock($monitor);
            }

            $incident->refresh();

            if ($incident->status === IncidentStatus::Resolved) {
                throw new DomainException('A resolved incident cannot be acknowledged.');
            }

            if ($incident->status === IncidentStatus::Acknowledged) {
                return $incident;
            }

            $incident->forceFill([
                'status' => IncidentStatus::Acknowledged,
                'acknowledged_at' => $at ?? now()->toImmutable(),
                'acknowledged_by' => $by?->getKey(),
            ])->save();

            return $incident;
        });
    }

    /** Olayı çözer: süreyi yazar ve izleyicideki açık olay bağlantısını temizler. Çözülmüş olay değişmez. */
    public function resolve(
        MonitoringIncident $incident,
        IncidentResolveReason $reason,
        ?User $by = null,
        ?CarbonImmutable $at = null,
    ): MonitoringIncident {
        return DB::transaction(function () use ($incident, $reason, $by, $at): MonitoringIncident {
            $monitor = $incident->monitor()->withTrashed()->first();

            if ($monitor !== null) {
                $this->lock($monitor);
            }

            $incident->refresh();

            if ($incident->status === IncidentStatus::Resolved) {
                return $incident;
            }

            $resolvedAt = $at ?? now()->toImmutable();

            $incident->forceFill([
                'status' => IncidentStatus::Resolved,
                'resolved_at' => $resolvedAt,
                'resolved_by' => $by?->getKey(),
                'resolve_reason' => $reason,
                'duration_seconds' => max(0, $resolvedAt->getTimestamp() - $incident->started_at->getTimestamp()),
            ])->save();

            if ($monitor !== null && $monitor->open_incident_id === $incident->getKey()) {
                $monitor->forceFill(['open_incident_id' => null])->saveQuietly();
            }

            return $incident;
        });
    }

    /** İzleyicinin çözülmemiş olayı varsa çözer ve döndürür; yoksa null. */
    public function resolveOpenFor(
        InstallationMonitor $monitor,
        IncidentResolveReason $reason,
        ?User $by = null,
        ?CarbonImmutable $at = null,
    ): ?MonitoringIncident {
        $incident = $this->activeIncident($monitor);

        return $incident === null ? null : $this->resolve($incident, $reason, $by, $at);
    }

    /**
     * Yöneticinin elle açtığı olay. İzleyicinin açık olayı varsa o döndürülür (ikinci olay açılmaz).
     *
     * @param  array<string, string>  $body  İsteğe bağlı ilk "araştırılıyor" notu (dil => metin)
     */
    public function openManual(
        InstallationMonitor $monitor,
        ?User $by = null,
        array $body = [],
        ?CarbonImmutable $at = null,
    ): MonitoringIncident {
        return DB::transaction(function () use ($monitor, $by, $body, $at): MonitoringIncident {
            $this->lock($monitor);

            $existing = $this->activeIncident($monitor);

            if ($existing !== null) {
                return $existing;
            }

            $peak = $monitor->state->isUnhealthy() ? $monitor->state : HealthState::Degraded;
            $incident = $this->create($monitor, IncidentType::Manual, $peak, null, $at ?? now()->toImmutable());

            if (array_filter($body) !== []) {
                $this->addUpdate($incident, IncidentUpdateKind::Investigating, $body, false, $by);
            }

            return $incident;
        });
    }

    /**
     * Durum sayfası bileşeni için elle olay açar (izleyiciye bağlı değildir). Bileşenin açık olayı varsa o döndürülür.
     *
     * @param  array<string, string>  $body  İsteğe bağlı ilk not (dil => metin)
     */
    public function openForComponent(
        Component $component,
        ?User $by = null,
        HealthState $peak = HealthState::Degraded,
        array $body = [],
        bool $public = false,
        ?CarbonImmutable $at = null,
    ): MonitoringIncident {
        return DB::transaction(function () use ($component, $by, $peak, $body, $public, $at): MonitoringIncident {
            Component::query()->whereKey($component->getKey())->lockForUpdate()->first();

            $existing = MonitoringIncident::query()
                ->where('component_id', $component->getKey())
                ->where('status', '<>', IncidentStatus::Resolved)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $incident = MonitoringIncident::query()->create([
                'component_id' => $component->getKey(),
                'type' => IncidentType::Manual,
                'peak_state' => $peak,
                'status' => IncidentStatus::Open,
                'started_at' => $at ?? now()->toImmutable(),
                'is_public' => $public,
            ]);

            if (array_filter($body) !== []) {
                $this->addUpdate($incident, IncidentUpdateKind::Investigating, $body, $public, $by);
            }

            return $incident;
        });
    }

    /** Olayı halka açık durum sayfasında yayınlar ya da yayından kaldırır (gizlilik: yalnız genel şablon metni çıkar). */
    public function setPublic(MonitoringIncident $incident, bool $public): MonitoringIncident
    {
        $incident->forceFill(['is_public' => $public])->save();

        return $incident;
    }

    /**
     * Güncelleme zincirine halka ekler. Halka açık güncellemenin metni desteklenen TÜM dillerde dolu olmalıdır
     * (halka açık sayfa her dilde tam görünür); dahili güncellemede en az bir dilde metin yeterlidir.
     *
     * @param  array<string, string>  $body  Dil => metin
     */
    public function addUpdate(
        MonitoringIncident $incident,
        IncidentUpdateKind $kind,
        array $body,
        bool $public = false,
        ?User $by = null,
    ): IncidentUpdate {
        $body = array_filter($body, fn ($text): bool => filled($text));

        if ($body === []) {
            throw new InvalidArgumentException('An incident update needs a body in at least one language.');
        }

        if ($public) {
            $missing = array_diff(array_keys((array) config('locales.supported')), array_keys($body));

            if ($missing !== []) {
                throw new InvalidArgumentException('A public update needs a body in every supported language; missing: '.implode(', ', $missing));
            }
        }

        $update = new IncidentUpdate([
            'incident_id' => $incident->getKey(),
            'kind' => $kind,
            'is_public' => $public,
            'created_by' => $by?->getKey(),
            'created_at' => now()->toImmutable(),
        ]);
        $update->setTranslations('body', $body);
        $update->save();

        return $update;
    }

    /** İzleyicinin çözülmemiş olayı (varsa). */
    public function activeIncident(InstallationMonitor $monitor): ?MonitoringIncident
    {
        return MonitoringIncident::query()
            ->where('monitor_id', $monitor->getKey())
            ->where('status', '<>', IncidentStatus::Resolved)
            ->first();
    }

    private function create(
        InstallationMonitor $monitor,
        IncidentType $type,
        HealthState $peak,
        ?StateReason $reason,
        CarbonImmutable $at,
    ): MonitoringIncident {
        try {
            $incident = MonitoringIncident::query()->create([
                'monitor_id' => $monitor->getKey(),
                'type' => $type,
                'peak_state' => $peak,
                'status' => IncidentStatus::Open,
                'started_at' => $at,
                'root_cause' => $reason ?? $monitor->state_reason,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Eşzamanlı bir açılış kazandı: onu kötüleştirip döndürmek açık olayı tek tutar.
            $existing = $this->activeIncident($monitor);

            if ($existing === null) {
                throw new DomainException('Incident creation conflicted but no open incident was found.');
            }

            return $this->escalate($existing, $peak);
        }

        $monitor->forceFill(['open_incident_id' => $incident->getKey()])->saveQuietly();

        return $incident;
    }

    /** İzleyici satırını işlem boyunca kilitler (olay açma/kapatma yarışlarını önler). */
    private function lock(InstallationMonitor $monitor): void
    {
        InstallationMonitor::query()->withTrashed()->whereKey($monitor->getKey())->lockForUpdate()->first();
    }
}
