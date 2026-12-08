<?php

namespace App\Listeners\Integration;

use App\Enums\Comms\NotificationEvent;
use App\Enums\Licensing\ReleaseStatus;
use App\Models\LicenseRelease;
use App\Services\Integration\Jobs\NotifyReleaseCustomers;
use App\Services\Integration\Signals\LicenseSignals;

/**
 * Sürümün durumu yayınlandı ya da geri çekildi olarak değişince yöneticilere hemen, müşterilere kuyrukta bildirim verir.
 * Taslak, işleniyor ve başarısız geçişleri bildirim üretmez.
 */
final class AnnounceRelease
{
    public function __construct(private readonly LicenseSignals $signals) {}

    public function whenUpdated(LicenseRelease $release): void
    {
        if (! $release->wasChanged('status')) {
            return;
        }

        match ($release->status) {
            ReleaseStatus::Published => $this->published($release),
            ReleaseStatus::Withdrawn => $this->withdrawn($release),
            default => null,
        };
    }

    private function published(LicenseRelease $release): void
    {
        $this->signals->releasePublished($release);
        NotifyReleaseCustomers::dispatch($release->getKey(), NotificationEvent::ReleasePublished)->afterCommit();
    }

    private function withdrawn(LicenseRelease $release): void
    {
        $this->signals->releaseWithdrawn($release);
        NotifyReleaseCustomers::dispatch($release->getKey(), NotificationEvent::ReleaseWithdrawn)->afterCommit();
    }
}
