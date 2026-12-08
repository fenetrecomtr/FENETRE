<?php

namespace App\Contracts\Dashboard;

use App\Support\Dashboard\DashboardFilter;
use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\Rows\CustomerRow;

/**
 * Müşteri sayıları ve son eklenenler.
 * Uygulaması `App\Support\Dashboard\Sources\EloquentCustomerMetrics`; bağ `MetricsServiceProvider` içinde kurulur.
 */
interface CustomerMetrics
{
    /** @return MetricResult<int> */
    public function total(): MetricResult;

    /** @return MetricResult<int> */
    public function newInRange(DashboardFilter $filter): MetricResult;

    /** @return MetricResult<list<CustomerRow>> */
    public function recent(int $limit): MetricResult;
}
