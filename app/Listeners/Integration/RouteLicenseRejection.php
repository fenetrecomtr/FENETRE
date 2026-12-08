<?php

namespace App\Listeners\Integration;

use App\Enums\Licensing\ActivationStatus;
use App\Enums\Licensing\CheckOutcome;
use App\Enums\Licensing\LicenseEndpoint;
use App\Models\LicenseActivation;
use App\Models\LicenseCheckLog;
use App\Services\Integration\Signals\LicenseSignals;

/**
 * Reddedilen `activate` çağrısını nedenine göre bildirir: alan adı başka bir lisansta etkinse "alan adı çakışması",
 * değilse ve etkinleştirme hakkı dolmuşsa "etkinleştirme sınırı". Diğer çağrılar bildirim üretmez.
 */
final class RouteLicenseRejection
{
    public function __construct(private readonly LicenseSignals $signals) {}

    public function whenCreated(LicenseCheckLog $log): void
    {
        $license = $log->license;

        if ($license === null || $log->endpoint !== LicenseEndpoint::Activate || $log->outcome !== CheckOutcome::DomainMismatch || blank($log->domain)) {
            return;
        }

        $dedupe = now()->format('Y-m-d').'-'.hash('sha256', (string) $log->domain);

        $takenElsewhere = LicenseActivation::query()
            ->where('domain', $log->domain)
            ->where('status', ActivationStatus::Active)
            ->where('license_id', '!=', $license->getKey())
            ->exists();

        if ($takenElsewhere) {
            $this->signals->domainConflict($license, (string) $log->domain, $dedupe);

            return;
        }

        $activeCount = $license->activations()->where('status', ActivationStatus::Active)->count();

        if ($activeCount >= $license->max_activations) {
            $this->signals->activationLimitReached($license, $dedupe);
        }
    }
}
