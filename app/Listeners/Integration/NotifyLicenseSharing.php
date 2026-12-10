<?php

namespace App\Listeners\Integration;

use App\Services\Integration\Signals\LicenseSignals;
use App\Services\Licensing\Events\LicenseSharingSuspected;

/** Lisans paylaşımı şüphesini alan adı uyuşmazlığı olarak bildirir; otomatik askıya alma olduysa askı bildirimi de gider. */
final class NotifyLicenseSharing
{
    public function __construct(private readonly LicenseSignals $signals) {}

    public function handle(LicenseSharingSuspected $event): void
    {
        $license = $event->license;

        $this->signals->domainConflict($license, implode(', ', $event->domains), 'sharing-'.now()->format('Y-m-d'));

        if ($event->suspended) {
            $this->signals->suspended($license, (string) $license->statusReasonLabel($license->customer?->locale));
        }
    }
}
