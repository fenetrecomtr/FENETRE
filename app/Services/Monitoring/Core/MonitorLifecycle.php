<?php

namespace App\Services\Monitoring\Core;

use App\Enums\Monitoring\IncidentResolveReason;
use App\Enums\Monitoring\MaintenanceRecurrence;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MaintenanceWindow;
use App\Models\User;
use App\Services\Monitoring\Engine\HealthEvaluator;
use App\Services\Monitoring\Incidents\IncidentManager;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * İzleyicinin yaşam döngüsü işlemleri: duraklatma, sürdürme, hızlı bakım, silme ve heartbeat anahtarı üretimi.
 * Durum değişen her işlem sonunda sağlık değerlendiricisi çalıştırılır; böylece görünen durum hemen güncellenir.
 */
class MonitorLifecycle
{
    public function __construct(
        private readonly HealthEvaluator $evaluator,
        private readonly IncidentManager $incidents,
    ) {}

    /** İzleyiciyi duraklatır; isteğe bağlı gerekçe saklanır. */
    public function pause(InstallationMonitor $monitor, ?string $reason = null): void
    {
        $this->setEnabled($monitor, false, filled($reason) ? $reason : null);
    }

    /** Duraklatılmış izleyiciyi sürdürür ve ilk denetimi hemen planlar. */
    public function resume(InstallationMonitor $monitor): void
    {
        $monitor->update(['is_enabled' => true, 'disabled_reason' => null]);
        $monitor->forceFill(['next_probe_at' => now()])->save();
        $this->evaluate($monitor);
    }

    /** İzleyiciyi açar ya da kapatır (toplu işlemler için); kapatma gerekçesi isteğe bağlıdır. */
    public function setEnabled(InstallationMonitor $monitor, bool $enabled, ?string $reason = null): void
    {
        $monitor->update(['is_enabled' => $enabled, 'disabled_reason' => $reason]);
        $this->evaluate($monitor);
    }

    /** İzleyiciyi şimdiden başlayan, verilen dakika kadar süren tek seferlik bir bakım penceresine alır. */
    public function putInMaintenance(InstallationMonitor $monitor, int $minutes): MaintenanceWindow
    {
        $window = MaintenanceWindow::query()->create([
            'title' => __('monitoring_panel.maintenance.quick_title', ['label' => $monitor->installation->label]),
            'applies_to_all' => false,
            'starts_at' => CarbonImmutable::now(),
            'duration_minutes' => $minutes,
            'timezone' => config('app.timezone'),
            'recurrence' => MaintenanceRecurrence::None,
            'suppress_notifications' => true,
        ]);
        $window->monitors()->attach($monitor->getKey());
        $this->evaluate($monitor);

        return $window;
    }

    /** İzleyiciyi yumuşak siler; açık olay aynı işlemde kapatılır (olay kapanıp izleyici açık kalmaz). */
    public function delete(InstallationMonitor $monitor, ?User $by = null): void
    {
        DB::transaction(function () use ($monitor, $by): void {
            $this->incidents->resolveOpenFor($monitor, IncidentResolveReason::MonitoringDisabled, $by);
            $monitor->delete();
        });
    }

    /**
     * Yeni heartbeat anahtarı üretir; veritabanında yalnız özeti ve son altı karakteri saklanır.
     * Düz metin anahtar yalnızca bu çağrının dönüş değeridir.
     */
    public function issueHeartbeatToken(InstallationMonitor $monitor): string
    {
        $token = Str::random(48);
        $monitor->forceFill([
            'heartbeat_token_hash' => hash('sha256', $token),
            'heartbeat_token_hint' => substr($token, -6),
        ])->save();

        return $token;
    }

    private function evaluate(InstallationMonitor $monitor): void
    {
        $this->evaluator->onTick($monitor, CarbonImmutable::now());
    }
}
