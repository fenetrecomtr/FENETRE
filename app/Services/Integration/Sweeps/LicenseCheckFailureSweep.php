<?php

namespace App\Services\Integration\Sweeps;

use App\Enums\Licensing\CheckOutcome;
use App\Models\LicenseCheckLog;
use App\Services\Integration\Signals\LicenseSignals;
use Carbon\CarbonImmutable;

/**
 * Son penceredeki lisans denetim çağrılarının başarısızlık oranı eşiği aşarsa yöneticileri uyarır. Küçük örneklemde
 * (az çağrı) oran anlamsız olduğundan asgari çağrı sayısı aranır. Hız sınırı aşımı (429) başarısızlık sayılmaz.
 */
final class LicenseCheckFailureSweep implements Sweep
{
    private const WINDOW_MINUTES = 15;

    private const MIN_CALLS = 20;

    private const THRESHOLD_PERCENT = 30;

    public function __construct(private readonly LicenseSignals $signals) {}

    public function group(): SweepGroup
    {
        return SweepGroup::Frequent;
    }

    public function name(): string
    {
        return 'license-check-failures';
    }

    public function run(CarbonImmutable $now): int
    {
        $outcomes = LicenseCheckLog::query()
            ->where('created_at', '>=', $now->subMinutes(self::WINDOW_MINUTES))
            ->where('outcome', '!=', CheckOutcome::RateLimited)
            ->selectRaw('outcome, COUNT(*) as total')
            ->groupBy('outcome')
            ->pluck('total', 'outcome');

        $total = (int) $outcomes->sum();

        if ($total < self::MIN_CALLS) {
            return 0;
        }

        $healthy = (int) ($outcomes[CheckOutcome::Active->value] ?? 0);
        $percent = (int) round(($total - $healthy) / $total * 100);

        if ($percent < self::THRESHOLD_PERCENT) {
            return 0;
        }

        $this->signals->checkFailureSpike($percent, self::WINDOW_MINUTES, $now->format('Y-m-d-H').intdiv($now->minute, self::WINDOW_MINUTES));

        return 1;
    }
}
