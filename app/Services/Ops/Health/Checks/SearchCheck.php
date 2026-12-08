<?php

namespace App\Services\Ops\Health\Checks;

use App\Services\Ops\Health\HealthCheck;
use App\Services\Ops\Health\HealthCheckKey;
use App\Services\Ops\Health\HealthResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/** Meilisearch: yalnız `SCOUT_DRIVER=meilisearch` iken `/health` ucuna 2 saniyelik ping. Veritabanı motorunda geçerli değildir. */
final class SearchCheck implements HealthCheck
{
    private const TIMEOUT_SECONDS = 2;

    public function key(): HealthCheckKey
    {
        return HealthCheckKey::Search;
    }

    public function run(): HealthResult
    {
        if (config('scout.driver') !== 'meilisearch') {
            return HealthResult::unknown('not_applicable');
        }

        $host = rtrim((string) config('scout.meilisearch.host'), '/');
        $started = hrtime(true);

        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)->get($host.'/health');
        } catch (ConnectionException) {
            return HealthResult::critical('unreachable');
        }

        $latency = (int) round((hrtime(true) - $started) / 1_000_000);

        return $response->successful() && $response->json('status') === 'available'
            ? HealthResult::ok('ok', ['latency_ms' => $latency])
            : HealthResult::critical('unhealthy', ['http_status' => $response->status()]);
    }
}
