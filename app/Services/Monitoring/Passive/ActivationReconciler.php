<?php

namespace App\Services\Monitoring\Passive;

use App\Enums\Licensing\ActivationStatus;
use App\Models\LicenseActivation;
use App\Models\Monitoring\InstallationMonitor;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Pull güvencesi (`monitoring:reconcile`): `InstallationSeen` olayı kaçsa bile izleyiciyi lisans bağının
 * `last_seen_at` değeriyle uzlaştırır. Yalnızca izleyiciden daha yeni görülmüş aktif bağlar işlenir.
 */
class ActivationReconciler
{
    private const CHUNK = 200;

    public function __construct(private readonly PassiveSignalRecorder $recorder) {}

    /** @return int İzleyiciye yansıtılan sinyal sayısı */
    public function reconcile(): int
    {
        $recorded = 0;

        LicenseActivation::query()
            ->where('status', ActivationStatus::Active)
            ->whereNotNull('installation_id')
            ->with('installation')
            ->chunkById(self::CHUNK, function ($activations) use (&$recorded): void {
                // Son pasif sinyal zamanları parça başına tek sorguyla alınır (aktivasyon başına sorgu yok).
                $lastPassive = InstallationMonitor::query()
                    ->whereIn('installation_id', $activations->pluck('installation_id'))
                    ->pluck('last_passive_at', 'installation_id');

                foreach ($activations as $activation) {
                    $installation = $activation->installation;

                    if ($installation === null || ! $this->isBehind($lastPassive->get($installation->getKey()), $activation->last_seen_at)) {
                        continue;
                    }

                    if ($this->recorder->record($installation, 'reconcile', $activation->reported_version, $activation->last_seen_at)) {
                        $recorded++;
                    }
                }
            });

        return $recorded;
    }

    /** İzleyici yok ya da son pasif sinyal bağın son görülmesinden eski mi? */
    private function isBehind(mixed $lastPassive, CarbonInterface $seenAt): bool
    {
        return $lastPassive === null || CarbonImmutable::parse($lastPassive)->lessThan($seenAt);
    }
}
