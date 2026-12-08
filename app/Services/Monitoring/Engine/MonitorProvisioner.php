<?php

namespace App\Services\Monitoring\Engine;

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\IncidentResolveReason;
use App\Enums\Monitoring\MonitorSource;
use App\Enums\Monitoring\StateReason;
use App\Models\Installation;
use App\Models\Monitoring\InstallationMonitor;
use App\Services\Monitoring\Incidents\IncidentManager;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Kurulum başına tam bir izleyici: otomatik (lisans) ve elle ekleme aynı yoldan geçer.
 *
 * Alan adı olan kurulumda aktif denetim açık başlar, yoksa yalnız pasif sinyal beklenir. Kurulum silinince
 * izleyici de silinir ve açık olay kapanır; geri alınınca izleyici döner. İzleyici silinmiş olsa bile kayıt
 * tekrar oluşturulmaz, geri getirilir (kurulum başına tek satır kuralı).
 */
class MonitorProvisioner
{
    public function __construct(private readonly IncidentManager $incidents) {}

    /**
     * Kurulumun izleyicisini döndürür; yoksa oluşturur. Silinmiş izleyiciyi yalnız bilinçli çağrı
     * (`$reviveDeleted`, panelden elle ekleme) geri getirir; otomatik yollar (pasif sinyal, uzlaştırma) yönetici
     * silmesini geri almaz ve silinmiş kaydı olduğu gibi döndürür. Çağrı yinelenebilir.
     */
    public function ensureFor(Installation $installation, MonitorSource $source = MonitorSource::Manual, bool $reviveDeleted = true): InstallationMonitor
    {
        $existing = InstallationMonitor::withTrashed()->where('installation_id', $installation->getKey())->first();

        if ($existing !== null) {
            return $reviveDeleted ? $this->revive($existing) : $existing;
        }

        try {
            return InstallationMonitor::query()->forceCreate([
                'installation_id' => $installation->getKey(),
                'source' => $source,
                'probe_enabled' => filled($installation->domain),
                'state' => HealthState::Pending,
                'state_reason' => StateReason::AwaitingFirstCheck,
                'state_since' => CarbonImmutable::now(),
                'next_probe_at' => CarbonImmutable::now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            // Eşzamanlı bir çağrı kazandı: onun kaydını kullanmak izleyiciyi tek tutar.
            return InstallationMonitor::withTrashed()->where('installation_id', $installation->getKey())->firstOrFail();
        }
    }

    /**
     * Alan adı değişti: denetim hedefi yeniden türetilir, önceki alan adının sağlık geçmişi sayaçlardan atılır
     * ve ilk denetim hemen yapılır. Eski alan adına bağlı açık olay kapatılır.
     */
    public function syncProbeUrl(Installation $installation): void
    {
        $monitor = InstallationMonitor::query()->where('installation_id', $installation->getKey())->first();

        if ($monitor === null) {
            return;
        }

        $this->incidents->resolveOpenFor($monitor, IncidentResolveReason::Manual);

        $now = CarbonImmutable::now();
        $monitor->forceFill([
            'probe_enabled' => filled($installation->domain),
            'state' => HealthState::Pending,
            'state_reason' => StateReason::AwaitingFirstCheck,
            'state_since' => $now,
            'health' => null,
            'consecutive_failures' => 0,
            'consecutive_successes' => 0,
            'consecutive_slow' => 0,
            'is_flapping' => false,
            'flapping_since' => null,
            'flap_score' => 0,
            'last_probe_at' => null,
            'last_probe_ok_at' => null,
            'last_signal_at' => $monitor->last_passive_at,
            'tls_expires_at' => null,
            'next_probe_at' => $now,
        ])->save();
    }

    /** Kurulum silindi: açık olay `installation_removed` ile çözülür, izleyici yumuşak silinir. */
    public function remove(Installation $installation): void
    {
        $monitor = InstallationMonitor::query()->where('installation_id', $installation->getKey())->first();

        if ($monitor === null) {
            return;
        }

        $this->incidents->resolveOpenFor($monitor, IncidentResolveReason::InstallationRemoved);
        $monitor->delete();
    }

    /** Kurulum geri alındı: izleyici döner (yoksa oluşturulur). */
    public function restore(Installation $installation): void
    {
        $this->ensureFor($installation);
    }

    /**
     * İzleyicisi olmayan kurulumlara izleyici ekler (yedekten dönüş, geçiş ya da kaçan olay sonrası).
     *
     * @return int Oluşturulan izleyici sayısı
     */
    public function syncAll(): int
    {
        $created = 0;

        Installation::query()->whereDoesntHave('monitor', fn ($query) => $query->withTrashed())->each(function (Installation $installation) use (&$created): void {
            $this->ensureFor($installation);
            $created++;
        });

        return $created;
    }

    private function revive(InstallationMonitor $monitor): InstallationMonitor
    {
        if ($monitor->trashed()) {
            $monitor->restore();
        }

        return $monitor;
    }
}
