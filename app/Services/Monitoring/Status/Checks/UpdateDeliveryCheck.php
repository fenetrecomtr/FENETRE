<?php

namespace App\Services\Monitoring\Status\Checks;

use App\Enums\Licensing\ReleaseStatus;
use App\Enums\Monitoring\HealthState;
use App\Models\LicenseRelease;
use App\Services\Licensing\Release\ReleaseFiles;
use Throwable;

/** Güncelleme dağıtımı: yayında olan en son sürümün paket dosyası diskte okunabilir mi? */
final class UpdateDeliveryCheck implements ComponentCheck
{
    public function __construct(private readonly ReleaseFiles $files) {}

    public function evaluate(): HealthState
    {
        try {
            $latest = LicenseRelease::query()
                ->where('status', ReleaseStatus::Published)
                ->orderByDesc('published_at')
                ->first();

            // Henüz hiç sürüm yayımlanmamışsa dağıtım hizmeti bozuk değildir.
            if ($latest === null) {
                return HealthState::Up;
            }

            return $this->files->exists($latest) ? HealthState::Up : HealthState::Down;
        } catch (Throwable) {
            return HealthState::Down;
        }
    }
}
