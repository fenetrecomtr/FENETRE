<?php

namespace App\Services\Integration\Sweeps;

use App\Services\Integration\Signals\SystemSignals;
use App\Support\Pwa\HealthReport;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * PWA kurulabilirlik ön kontrolünde (ayar sayfasındaki "Durum Kontrolü") başarısız madde sayısı artınca bildirir.
 * `https` maddesi istek bağlamına bağlı olduğundan komut satırında değerlendirilmez.
 */
final class PwaHealthSweep implements Sweep
{
    private const CACHE_KEY = 'integration:pwa-health:issues';

    /** İstek bağlamına bağlı, zamanlanmış görevde anlamsız olan kontroller. */
    private const REQUEST_BOUND = ['https'];

    public function __construct(private readonly HealthReport $report, private readonly SystemSignals $signals) {}

    public function group(): SweepGroup
    {
        return SweepGroup::Daily;
    }

    public function name(): string
    {
        return 'pwa-health';
    }

    public function run(CarbonImmutable $now): int
    {
        $failed = count(array_filter($this->report->checks(), fn (bool $passed, string $key): bool => ! $passed && ! in_array($key, self::REQUEST_BOUND, true), ARRAY_FILTER_USE_BOTH));
        $previous = (int) Cache::get(self::CACHE_KEY, 0);

        Cache::forever(self::CACHE_KEY, $failed);

        if ($failed === 0 || $failed <= $previous) {
            return 0;
        }

        $this->signals->pwaHealthDegraded($failed, 'pwa-health-'.$now->toDateString().'-'.$failed);

        return 1;
    }
}
