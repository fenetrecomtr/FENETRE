<?php

namespace App\Services\Ops\Health\Checks;

use App\Services\Ops\Health\HealthCheck;
use App\Services\Ops\Health\HealthCheckKey;
use App\Services\Ops\Health\HealthResult;

/** Reverb (WebSocket) sunucusu: yerel TCP bağlantısı, 1 saniye zaman aşımı. Yayın sürücüsü Reverb değilse geçerli değildir. */
final class ReverbCheck implements HealthCheck
{
    private const TIMEOUT_SECONDS = 1.0;

    public function key(): HealthCheckKey
    {
        return HealthCheckKey::Reverb;
    }

    public function run(): HealthResult
    {
        if (config('broadcasting.default') !== 'reverb') {
            return HealthResult::unknown('not_applicable');
        }

        $host = (string) config('reverb.servers.reverb.host', '127.0.0.1');
        $port = (int) config('reverb.servers.reverb.port', 8113);
        $started = hrtime(true);

        $socket = @fsockopen($host === '0.0.0.0' ? '127.0.0.1' : $host, $port, $errorCode, $errorMessage, self::TIMEOUT_SECONDS);

        if ($socket === false) {
            return HealthResult::critical('unreachable');
        }

        fclose($socket);

        return HealthResult::ok('ok', ['connect_ms' => (int) round((hrtime(true) - $started) / 1_000_000)]);
    }
}
