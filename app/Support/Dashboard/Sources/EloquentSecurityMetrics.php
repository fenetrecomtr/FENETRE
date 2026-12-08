<?php

namespace App\Support\Dashboard\Sources;

use App\Contracts\Dashboard\SecurityMetrics;
use App\Support\Dashboard\Cache\RemembersMetric;
use App\Support\Dashboard\DashboardDomain;
use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\Security\SecurityAdvisor;

/**
 * Güvenlik uyarıları (kullanıcıdan bağımsız, önbellekli). Kullanıcıya özel erteleme sunumda
 * `SecurityAdvisor::visibleTo()` ile uygulanır; böylece tek önbellek değeri herkese hizmet eder.
 */
final class EloquentSecurityMetrics implements SecurityMetrics
{
    use RemembersMetric;

    public function __construct(private readonly SecurityAdvisor $advisor) {}

    public function alerts(): MetricResult
    {
        return $this->remember(DashboardDomain::Security, 'alerts', null, (int) config('panel.dashboard.cache_ttl.security', 120), function (): MetricResult {
            $alerts = $this->advisor->alerts();

            return $alerts === [] ? MetricResult::empty() : MetricResult::value($alerts);
        });
    }
}
