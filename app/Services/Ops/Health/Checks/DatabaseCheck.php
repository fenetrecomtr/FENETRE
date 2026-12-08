<?php

namespace App\Services\Ops\Health\Checks;

use App\Services\Ops\Health\HealthCheck;
use App\Services\Ops\Health\HealthCheckKey;
use App\Services\Ops\Health\HealthResult;
use Illuminate\Support\Facades\DB;

/** Veritabanı bağlantısı: `SELECT 1` gecikmesi. Bağlanamazsa kritik; yavaş yanıt uyarıdır. */
final class DatabaseCheck implements HealthCheck
{
    /** Bu süreyi (ms) aşan basit sorgu "yavaş" sayılır. */
    private const SLOW_MS = 250;

    public function key(): HealthCheckKey
    {
        return HealthCheckKey::Database;
    }

    public function run(): HealthResult
    {
        $started = hrtime(true);
        DB::select('SELECT 1');
        $latency = (int) round((hrtime(true) - $started) / 1_000_000);

        return $latency > self::SLOW_MS
            ? HealthResult::warning('slow', ['latency_ms' => $latency])
            : HealthResult::ok('ok', ['latency_ms' => $latency]);
    }
}
