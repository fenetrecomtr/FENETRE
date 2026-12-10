<?php

namespace App\Support\Dashboard\Cache;

use App\Support\Dashboard\DashboardDomain;
use App\Support\Dashboard\DashboardFilter;
use App\Support\Dashboard\DashboardRangePreset;
use App\Support\Dashboard\MetricResult;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Ölçüm kaynaklarının ortak önbellek davranışı.
 *
 *  - Anahtar: `dashboard:{alan}:{ölçüm}:{çağ}:{süzgeç özeti}`; alan çağı artınca eski değerler erişilmez olur
 *    (bayat kopya `dashboard:{alan}:{ölçüm}:stale:{süzgeç özeti}` çağdan bağımsızdır).
 *  - Hesap kısa süreli kilitle korunur (aynı anda tek hesap, sürü etkisi yok); kilit alınamazsa son bayat değer döner.
 *  - Kaynak sorgusu istisna fırlatırsa `report()` edilir ve `unavailable` döner (bileşen çökmez, hata "0" görünmez);
 *    başarısız sonuç ÖNBELLEĞE YAZILMAZ.
 *  - Özel tarih aralığı istemci kontrollüdür (yüzlerce farklı aralık = yüzlerce anahtar); bu yüzden kısa ömürlüdür
 *    (`panel.dashboard.custom_range_ttl`) ve bayat kopya taze kopyadan uzun yaşamaz (çarpan 1); hazır dönemler normal süreyle önbelleklenir.
 *  - 250 ms'den yavaş hesaplar uyarı olarak günlüğe yazılır (alan + ölçüm adı; içerik yok).
 */
trait RemembersMetric
{
    /** Bayat kopya, tazelik süresinin bu katı kadar saklanır. */
    private const STALE_MULTIPLIER = 5;

    /** Yavaş ölçüm günlük eşiği (milisaniye). */
    private const SLOW_THRESHOLD_MS = 250;

    /**
     * @template T
     *
     * @param  Closure(): MetricResult<T>  $compute
     * @return MetricResult<T>
     */
    protected function remember(DashboardDomain $domain, string $metric, ?DashboardFilter $filter, int $ttl, Closure $compute): MetricResult
    {
        $staleMultiplier = self::STALE_MULTIPLIER;

        if ($filter?->preset === DashboardRangePreset::Custom) {
            $ttl = min($ttl, (int) config('panel.dashboard.custom_range_ttl', 30));
            $staleMultiplier = 1;
        }

        $key = sprintf('dashboard:%s:%s:%d:%s', $domain->value, $metric, DashboardEpoch::current($domain), $filter?->hash() ?? '-');

        $fresh = MetricResultStore::decode(Cache::get($key));

        if ($fresh !== null) {
            return $fresh;
        }

        // Bayat kopya çağdan bağımsızdır: çağ artıp taze anahtar boşalsa da kilit zaman aşımında son değer sunulabilir.
        $staleKey = sprintf('dashboard:%s:%s:stale:%s', $domain->value, $metric, $filter?->hash() ?? '-');

        try {
            return Cache::lock('lock:'.$key, 10)->block(2, function () use ($key, $staleKey, $domain, $metric, $ttl, $staleMultiplier, $compute): MetricResult {
                // Kilidi beklerken başka istek hesaplamış olabilir.
                $computed = MetricResultStore::decode(Cache::get($key));

                return $computed ?? $this->compute($key, $staleKey, $domain, $metric, $ttl, $staleMultiplier, $compute);
            });
        } catch (LockTimeoutException) {
            return MetricResultStore::decode(Cache::get($staleKey)) ?? MetricResult::unavailable();
        }
    }

    /**
     * @param  Closure(): MetricResult<mixed>  $compute
     * @return MetricResult<mixed>
     */
    private function compute(string $key, string $staleKey, DashboardDomain $domain, string $metric, int $ttl, int $staleMultiplier, Closure $compute): MetricResult
    {
        $started = hrtime(true);

        try {
            $result = $compute();
        } catch (Throwable $exception) {
            report($exception);

            return MetricResult::unavailable();
        }

        $elapsed = (hrtime(true) - $started) / 1_000_000;

        if ($elapsed > self::SLOW_THRESHOLD_MS) {
            Log::warning('dashboard.slow_metric', ['domain' => $domain->value, 'metric' => $metric, 'ms' => (int) $elapsed]);
        }

        $payload = MetricResultStore::encode($result);
        Cache::put($key, $payload, $ttl);
        Cache::put($staleKey, $payload, $ttl * $staleMultiplier);

        return $result;
    }
}
