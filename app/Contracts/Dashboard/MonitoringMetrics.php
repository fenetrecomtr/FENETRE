<?php

namespace App\Contracts\Dashboard;

use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\MonitoringSnapshot;
use App\Support\Dashboard\Rows\IncidentRow;

/**
 * İzleme ölçümleri.
 * Uygulaması `App\Support\Dashboard\Sources\EloquentMonitoringMetrics`; bağ `MetricsServiceProvider` içinde kurulur.
 */
interface MonitoringMetrics
{
    /** @return MetricResult<MonitoringSnapshot> */
    public function snapshot(): MetricResult;

    /** @return MetricResult<list<IncidentRow>> */
    public function incidents(int $limit): MetricResult;

    /** @return MetricResult<int> */
    public function staleHeartbeatCount(): MetricResult;
}
