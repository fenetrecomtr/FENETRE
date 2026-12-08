<?php

namespace App\Jobs\Dashboard;

use App\Support\Dashboard\Cache\DashboardEpoch;
use App\Support\Dashboard\DashboardDomain;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Birleştirme penceresi sırasında düşen "alan değişti" sinyali için izleyen (trailing) yayın.
 * Pencere bitince tek sinyal çıkar; böylece art arda değişikliklerin sonuncusu istemciye mutlaka ulaşır.
 */
class FlushDashboardSignal implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $domain, public readonly string $kind = 'changed') {}

    public function handle(): void
    {
        $domain = DashboardDomain::tryFrom($this->domain);

        if ($domain !== null) {
            DashboardEpoch::flushPending($domain);
        }
    }
}
