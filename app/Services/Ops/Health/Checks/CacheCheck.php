<?php

namespace App\Services\Ops\Health\Checks;

use App\Services\Ops\Health\HealthCheck;
use App\Services\Ops\Health\HealthCheckKey;
use App\Services\Ops\Health\HealthResult;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/** Önbellek: rastgele anahtarla yaz-oku-sil denemesi. */
final class CacheCheck implements HealthCheck
{
    public function key(): HealthCheckKey
    {
        return HealthCheckKey::Cache;
    }

    public function run(): HealthResult
    {
        $key = 'ops:health:probe:'.Str::random(16);
        $value = Str::random(16);

        Cache::put($key, $value, 30);
        $read = Cache::get($key);
        Cache::forget($key);

        return $read === $value ? HealthResult::ok() : HealthResult::critical('roundtrip_failed');
    }
}
