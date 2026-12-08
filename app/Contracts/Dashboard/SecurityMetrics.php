<?php

namespace App\Contracts\Dashboard;

use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\Rows\SecurityAlert;

/**
 * Güvenlik uyarıları.
 * Uygulaması `App\Support\Dashboard\Sources\EloquentSecurityMetrics`; bağ `MetricsServiceProvider` içinde kurulur.
 */
interface SecurityMetrics
{
    /** @return MetricResult<list<SecurityAlert>> */
    public function alerts(): MetricResult;
}
