<?php

namespace App\Filament\Resources\Licensing\LicenseReleases\Pages;

use App\Enums\Licensing\ReleaseStatus;
use App\Filament\Actions\Licensing\ChannelInput;
use App\Filament\Resources\Licensing\LicenseReleases\LicenseReleaseResource;
use App\Models\LicenseRelease;
use App\Services\Licensing\Release\ReleaseChannel;
use App\Services\Licensing\Release\ReleaseDraft;
use App\Services\Licensing\Release\ReleaseException;
use App\Services\Licensing\Release\ReleasePublisher;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Sürüm paketini kaydeder: yüklenen dosya `ReleasePublisher` ile özel diske kopyalanır, incelenir ve
 * `processing` olarak kaydedilir; inceleme kuyruk işinde biter (`draft` ya da `failed`). Reddedilen paket çevrilmiş nedenle bildirilir.
 */
class CreateLicenseRelease extends CreateRecord
{
    protected static string $resource = LicenseReleaseResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $upload = $data['package'] ?? null;

        if (! $upload instanceof TemporaryUploadedFile) {
            throw new Halt;
        }

        $draft = new ReleaseDraft(
            channel: ChannelInput::from($data['channel'] ?? null) ?? ReleaseChannel::Stable,
            minFromVersion: filled($data['min_from_version'] ?? null) ? $data['min_from_version'] : null,
            releaseNotes: filled($data['release_notes'] ?? null) ? $data['release_notes'] : null,
            changelog: array_filter((array) ($data['changelog'] ?? []), filled(...)),
            rolloutPercent: (int) ($data['rollout_percent'] ?? 100),
        );

        try {
            return app(ReleasePublisher::class)->register($data['version'], $upload->getRealPath(), $upload->getClientOriginalName(), $draft);
        } catch (ReleaseException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->persistent()->send();

            throw new Halt;
        }
    }

    protected function getCreatedNotification(): ?Notification
    {
        /** @var LicenseRelease $release */
        $release = $this->getRecord();

        return match ($release->status) {
            ReleaseStatus::Processing => Notification::make()->info()->title(__('license_panel.created_release.processing')),
            ReleaseStatus::Failed => Notification::make()->warning()->title(__('license_panel.created_release.failed'))->body(__('license_releases.errors.'.$release->failure_reason)),
            default => Notification::make()->success()->title(__('license_panel.created_release.draft')),
        };
    }
}
