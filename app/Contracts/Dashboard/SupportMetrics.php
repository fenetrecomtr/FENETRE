<?php

namespace App\Contracts\Dashboard;

use App\Support\Dashboard\MetricResult;
use Carbon\CarbonInterval;

/**
 * Destek kuyruğu ölçümleri.
 * Uygulaması `App\Support\Dashboard\Sources\EloquentSupportMetrics`; bağ `MetricsServiceProvider` içinde kurulur.
 */
interface SupportMetrics
{
    /** @return MetricResult<int> */
    public function openCount(): MetricResult;

    /** @return MetricResult<int> */
    public function urgentCount(): MetricResult;

    /** @return MetricResult<int> */
    public function overdueCount(): MetricResult;

    /** @return MetricResult<int> */
    public function unassignedCount(): MetricResult;

    /** @return MetricResult<CarbonInterval> */
    public function oldestOpenAge(): MetricResult;
}
