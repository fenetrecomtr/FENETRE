<?php

namespace App\Support\Dashboard\Security;

use App\Support\Dashboard\Rows\SecurityAlert;

/** Canlı ortamda hata ayıklama modu açıksa ayrıntılı hata sayfaları iç bilgi sızdırır. */
final class DebugModeCheck implements SecurityCheck
{
    public function evaluate(): ?SecurityAlert
    {
        return config('app.debug') && app()->environment('production')
            ? new SecurityAlert(SecurityAlertKey::DebugMode->value, AlertSeverity::Critical->value, 'enabled')
            : null;
    }
}
