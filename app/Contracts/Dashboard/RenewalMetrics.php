<?php

namespace App\Contracts\Dashboard;

use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\Rows\RenewalRow;
use App\Support\Money;

/**
 * Yaklaşan yenilemeler.
 * Uygulaması `App\Support\Dashboard\Sources\EloquentRenewalMetrics`; bağ `MetricsServiceProvider` içinde kurulur.
 */
interface RenewalMetrics
{
    /** @return MetricResult<list<RenewalRow>> */
    public function upcoming(int $days, int $limit): MetricResult;

    /** @return MetricResult<array<string, Money>> */
    public function atRiskAmount(int $days): MetricResult;
}
