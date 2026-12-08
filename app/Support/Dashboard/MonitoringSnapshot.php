<?php

namespace App\Support\Dashboard;

/** İzlenen kurulumların anlık durum sayıları (`total` etkin izleyicilerdir: bakım ve beklemede olanlar dahil, duraklatılmışlar hariç; `paused` ayrıca sayılır). */
final readonly class MonitoringSnapshot
{
    public function __construct(
        public int $total,
        public int $up,
        public int $degraded,
        public int $down,
        public int $stale,
        public int $flapping,
        public int $maintenance = 0,
        public int $paused = 0,
        public int $pending = 0,
    ) {}
}
