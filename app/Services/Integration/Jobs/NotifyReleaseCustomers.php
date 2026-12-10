<?php

namespace App\Services\Integration\Jobs;

use App\Enums\Comms\NotificationEvent;
use App\Enums\Licensing\ActivationStatus;
use App\Enums\Licensing\LicenseStatus;
use App\Enums\Licensing\ReleaseStatus;
use App\Models\License;
use App\Models\LicenseRelease;
use App\Services\Integration\Signals\LicenseSignals;
use App\Services\Licensing\Release\ReleaseChannel;
use App\Services\Licensing\Release\ReleaseSelector;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Yayınlanan ya da geri çekilen sürümü, o sürümün kanalını kullanan etkin lisans sahibi müşterilere bildirir.
 * Müşteri sayısı büyük olabileceğinden istek içinde değil kuyrukta, lisans lisans ilerleyerek çalışır; aynı müşteri
 * için tekrar gönderim tekilleştirme anahtarıyla engellenir (iş yeniden denense bile iki e-posta gitmez).
 */
final class NotifyReleaseCustomers implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $releaseId, public readonly NotificationEvent $event)
    {
        $this->onQueue((string) config('comms.queues.default', 'default'));
    }

    public function handle(LicenseSignals $signals): void
    {
        $release = LicenseRelease::query()->find($this->releaseId);

        if ($release === null || ! $this->matchesCurrentStatus($release)) {
            return;
        }

        License::query()
            ->with('customer')
            ->where('status', LicenseStatus::Active)
            ->whereIn('update_channel', $this->receivingChannels($release))
            ->whereHas('activations', fn ($query) => $query->where('status', ActivationStatus::Active))
            ->each(function (License $license) use ($release, $signals): void {
                // Kademeli yayında yalnız sürümü görebilen lisanslara bildirilir (yayın da geri çekme de).
                if (! ReleaseSelector::inRollout($release, $license)) {
                    return;
                }

                $signals->releaseForCustomer($this->event, $release, $license);
            });
    }

    /** Kuyrukta beklerken sürümün durumu değiştiyse (örn. yayından hemen sonra geri çekildi) bayat bildirim gönderilmez. */
    private function matchesCurrentStatus(LicenseRelease $release): bool
    {
        return match ($this->event) {
            NotificationEvent::ReleasePublished => $release->status === ReleaseStatus::Published,
            NotificationEvent::ReleaseWithdrawn => $release->status === ReleaseStatus::Withdrawn,
            default => true,
        };
    }

    /**
     * Sürümü görebilen lisans kanalları: kararlı sürümü tüm kanallar, beta sürümü yalnız beta kanalı görür.
     *
     * @return list<string>
     */
    private function receivingChannels(LicenseRelease $release): array
    {
        return array_values(collect(ReleaseChannel::cases())
            ->filter(fn (ReleaseChannel $channel): bool => in_array(ReleaseChannel::tryFrom((string) $release->channel), $channel->visibleChannels(), true))
            ->map(fn (ReleaseChannel $channel): string => $channel->value)
            ->all());
    }
}
