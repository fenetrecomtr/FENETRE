<?php

namespace App\Events\Monitoring;

use App\Models\Installation;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * ERP kurulumundan sunucuya bir çağrı geldi (günlük `check`, `activate`, güncelleme uçları). Lisans katmanı
 * çağrıyı işledikten sonra fırlatır; izleme bunu pasif sağlık sinyali olarak kaydeder.
 */
final class InstallationSeen
{
    use Dispatchable;

    public function __construct(
        public readonly Installation $installation,
        public readonly string $endpoint,
        public readonly ?string $clientVersion,
        public readonly string $outcome,
        public readonly CarbonInterface $at,
    ) {}
}
