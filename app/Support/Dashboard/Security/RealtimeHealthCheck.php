<?php

namespace App\Support\Dashboard\Security;

use App\Support\Dashboard\Rows\SecurityAlert;

/**
 * Gerçek zamanlı akış açıkken Reverb sunucusuna TCP ile ulaşılabiliyor mu? Ulaşılamazsa paneller yoklamaya düşer
 * (çalışmaya devam eder), bu yüzden yalnız bilgi/uyarı düzeyindedir.
 */
final class RealtimeHealthCheck implements SecurityCheck
{
    /** TCP bağlantı bekleme süresi (saniye). */
    private const TIMEOUT_SECONDS = 0.2;

    public function evaluate(): ?SecurityAlert
    {
        if (! config('panel.realtime.enabled')) {
            return null;
        }

        $host = (string) config('reverb.servers.reverb.host', '127.0.0.1');
        $host = in_array($host, ['0.0.0.0', '::', ''], true) ? '127.0.0.1' : $host;
        $port = (int) config('reverb.servers.reverb.port', 8113);

        $socket = @fsockopen($host, $port, $errorCode, $errorMessage, self::TIMEOUT_SECONDS);

        if ($socket === false) {
            return new SecurityAlert(SecurityAlertKey::Realtime->value, AlertSeverity::Warning->value, 'unreachable', params: ['port' => $port]);
        }

        fclose($socket);

        return null;
    }
}
