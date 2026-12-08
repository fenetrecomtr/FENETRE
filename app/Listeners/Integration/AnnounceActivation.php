<?php

namespace App\Listeners\Integration;

use App\Models\LicenseActivation;
use App\Services\Integration\Signals\LicenseSignals;

/** Lisans bir alan adına ilk kez bağlanınca müşteriye bilgi verir (yeniden etkinleştirmeler bildirilmez). */
final class AnnounceActivation
{
    public function __construct(private readonly LicenseSignals $signals) {}

    public function whenCreated(LicenseActivation $activation): void
    {
        $this->signals->activated($activation);
    }
}
