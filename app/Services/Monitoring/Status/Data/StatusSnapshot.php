<?php

namespace App\Services\Monitoring\Status\Data;

use App\Services\Monitoring\Status\PublicStatus;
use Carbon\CarbonImmutable;

/** Halka açık sayfanın tek bakışta tüm içeriği (HTML, JSON ve besleme aynı veriden üretilir). */
final readonly class StatusSnapshot
{
    /**
     * @param  list<GroupView>  $groups
     * @param  list<IncidentView>  $activeIncidents
     * @param  list<IncidentView>  $recentIncidents  Son günlerde çözülenler
     * @param  list<MaintenanceView>  $maintenance  Süren ve yaklaşan bakımlar
     */
    public function __construct(
        public PublicStatus $overall,
        public array $groups,
        public array $activeIncidents,
        public array $recentIncidents,
        public array $maintenance,
        public CarbonImmutable $generatedAt,
        public string $locale,
    ) {}
}
