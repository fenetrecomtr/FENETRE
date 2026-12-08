<?php

namespace App\Services\Monitoring\Status\Data;

use App\Services\Monitoring\Status\PublicStatus;

/** Sayfada gösterilen bir bileşen: ad, durum, 90 günlük çubuklar ve çalışma süresi yüzdesi. */
final readonly class ComponentView
{
    /**
     * @param  list<DayBar>  $bars
     * @param  string|null  $uptime  Ondalık metin (örn. "99.98") ya da veri yoksa null
     */
    public function __construct(
        public string $id,
        public string $name,
        public ?string $description,
        public PublicStatus $status,
        public array $bars,
        public ?string $uptime,
    ) {}
}
