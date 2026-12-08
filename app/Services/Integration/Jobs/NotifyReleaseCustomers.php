<?php

namespace App\Services\Integration\Jobs;

use App\Enums\Comms\NotificationEvent;
use App\Enums\Licensing\ActivationStatus;
use App\Enums\Licensing\LicenseStatus;
use App\Models\License;
use App\Models\LicenseRelease;
use App\Services\Integration\Signals\LicenseSignals;
use App\Services\Licensing\Release\ReleaseChannel;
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

        if ($release === null) {
            return;
        }

        License::query()
            ->with('customer')
            ->where('status', LicenseStatus::Active)
            ->whereIn('update_channel', $this->receivingChannels($release))
            ->whereHas('activations', fn ($query) => $query->where('status', ActivationStatus::Active))
            ->each(function (License $license) use ($release, $signals): void {
                $signals->releaseForCustomer($this->event, $release, $license);
            });
    }

    /**
     * Sürümü görebilen lisans kanalları: kararlı sürümü tüm kanallar, beta sürümü yalnız beta kanalı görür.
     *
     * @return list<string>
     */
    private function receivingChannels(LicenseRelease $release): array
    {
        return collect(ReleaseChannel::cases())
            ->filter(fn (ReleaseChannel $channel): bool => in_array(ReleaseChannel::tryFrom((string) $release->channel), $channel->visibleChannels(), true))
            ->map(fn (ReleaseChannel $channel): string => $channel->value)
            ->values()
            ->all();
    }
}
