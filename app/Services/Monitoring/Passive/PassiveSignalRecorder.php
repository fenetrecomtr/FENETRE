<?php

namespace App\Services\Monitoring\Passive;

use App\Enums\Monitoring\MonitorSource;
use App\Enums\Monitoring\StateReason;
use App\Models\Installation;
use App\Models\Monitoring\InstallationMonitor;
use App\Services\Monitoring\Engine\HealthEvaluator;
use App\Services\Monitoring\Engine\MonitorProvisioner;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * ERP kurulumundan gelen çağrıyı pasif sağlık sinyali olarak işler (`check`, `activate`, güncelleme uçları).
 *
 * Aynı izleyici için sinyaller dakikada en çok bir kez işlenir (günlük kontrol zaten seyrektir; sık çağıranın
 * yazma yükü sınırlanır) ama yeni bir sürüm bildirimi her zaman işlenir. Pasif sinyal "ulaşılabilir"in
 * kanıtıdır, "sağlıklı"nın değil: denetimi açık izleyicide kapalı kararı yine denetime bağlıdır.
 */
class PassiveSignalRecorder
{
    /** Aynı izleyici için iki işleme arasındaki en kısa süre (saniye). */
    public const THROTTLE_SECONDS = 60;

    public function __construct(
        private readonly MonitorProvisioner $provisioner,
        private readonly HealthEvaluator $evaluator,
    ) {}

    /**
     * @return bool Sinyal işlendi mi (kısıtlamaya takılan ya da izleyicisi olmayan çağrı false)
     */
    public function record(Installation $installation, string $endpoint, ?string $version, CarbonInterface $at, ?bool $clientHealthy = null): bool
    {
        // Silinmiş kurulumun izleyicisi bir sinyalle geri getirilmez.
        if ($installation->trashed()) {
            return false;
        }

        $monitor = $this->provisioner->ensureFor($installation, MonitorSource::License, reviveDeleted: false);

        // Yönetici izleyiciyi sildiyse sinyal onu diriltmez (silme izni + sudo anlamlı kalır).
        if ($monitor->trashed()) {
            return false;
        }

        $moment = CarbonImmutable::instance($at);

        if ($this->throttled($monitor, $moment, $version, $clientHealthy)) {
            return false;
        }

        // Heartbeat müşterinin kendi cron'udur, lisans çağrısı değildir: izleyicinin kaynağını değiştirmez.
        if ($endpoint !== 'heartbeat') {
            $this->adoptLicenseSource($monitor);
        }

        $this->evaluator->onPassiveSignal($monitor, $moment, $version, $clientHealthy);

        return true;
    }

    private function throttled(InstallationMonitor $monitor, CarbonImmutable $at, ?string $version, ?bool $clientHealthy = null): bool
    {
        // Kayıtlı sürüm en çok 32 karakterdir; karşılaştırma da aynı uzunlukta yapılır (uzun değer kısıtlamayı aşamaz).
        $newVersion = $version !== null && $version !== '' && mb_substr($version, 0, 32) !== $monitor->reported_version;

        // Heartbeat'in bildirdiği sağlık durumu değiştiyse kısıtlama uygulanmaz.
        $statusChanged = $clientHealthy !== null && ($clientHealthy === false) !== ($monitor->state_reason === StateReason::ClientReportedFailure);

        return ! $newVersion
            && ! $statusChanged
            && $monitor->last_passive_at !== null
            && abs($at->getTimestamp() - $monitor->last_passive_at->getTimestamp()) < self::THROTTLE_SECONDS;
    }

    /** Lisans bağı olan kurulumun izleyicisi "lisans" kaynaklıdır (elle eklenip sonradan aktive edilmiş olabilir). */
    private function adoptLicenseSource(InstallationMonitor $monitor): void
    {
        if ($monitor->source !== MonitorSource::License) {
            $monitor->forceFill(['source' => MonitorSource::License])->save();
        }
    }
}
