<?php

namespace App\Contracts\Dashboard;

use App\Support\Dashboard\DashboardFilter;
use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\Rows\PaymentFailureRow;
use App\Support\Dashboard\Rows\SeriesPoint;
use App\Support\Money;

/**
 * Gelir ölçümleri; tutarlar para birimi başına ayrı verilir (para birimleri toplanmaz).
 * Uygulaması `App\Support\Dashboard\Sources\EloquentRevenueMetrics`; bağ `MetricsServiceProvider` içinde kurulur.
 */
interface RevenueMetrics
{
    /** @return MetricResult<array<string, Money>> */
    public function collected(DashboardFilter $filter): MetricResult;

    /** @return MetricResult<array<string, Money>> */
    public function mrr(DashboardFilter $filter): MetricResult;

    /** @return MetricResult<array<string, list<SeriesPoint>>> */
    public function series(DashboardFilter $filter, string $grain): MetricResult;

    /** @return MetricResult<list<PaymentFailureRow>> */
    public function failures(DashboardFilter $filter, int $limit): MetricResult;

    /** @return MetricResult<int> */
    public function failureCount(DashboardFilter $filter): MetricResult;
}
