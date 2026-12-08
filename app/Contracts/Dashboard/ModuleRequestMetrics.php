<?php

namespace App\Contracts\Dashboard;

use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\Rows\ModuleRequestRow;

/**
 * Bekleyen modül talepleri.
 * Uygulaması `App\Support\Dashboard\Sources\EloquentModuleRequestMetrics`; bağ `MetricsServiceProvider` içinde kurulur.
 */
interface ModuleRequestMetrics
{
    /** @return MetricResult<list<ModuleRequestRow>> */
    public function open(int $limit): MetricResult;

    /** @return MetricResult<int> */
    public function openCount(): MetricResult;
}
