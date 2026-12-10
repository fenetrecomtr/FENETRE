<?php

namespace App\Filament\Resources\Licensing\LicenseReleases\Pages;

use App\Filament\Actions\Licensing\ChannelInput;
use App\Filament\Resources\Licensing\LicenseReleases\LicenseReleaseResource;
use App\Models\LicenseRelease;
use App\Services\Licensing\Release\ReleaseAttributes;
use App\Services\Licensing\Release\ReleaseChannel;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/** Taslak/başarısız sürümün paket dışı alanlarını düzenler (kanal, notlar, değişiklik günlüğü, atlama sınırı). */
class EditLicenseRelease extends EditRecord
{
    protected static string $resource = LicenseReleaseResource::class;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make()];
    }

    /** Kanal ve değişiklik günlüğü ham sütunlardır; forma tipli değer olarak verilir. */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var LicenseRelease $record */
        $record = $this->getRecord();

        return [
            ...$data,
            'channel' => ReleaseAttributes::channel($record)->value,
            'changelog' => ReleaseAttributes::changelog($record),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var LicenseRelease $record */
        $record->fill([
            'min_from_version' => filled($data['min_from_version'] ?? null) ? $data['min_from_version'] : null,
            'release_notes' => filled($data['release_notes'] ?? null) ? $data['release_notes'] : null,
            'rollout_percent' => (int) ($data['rollout_percent'] ?? $record->rollout_percent),
        ]);
        $record->forceFill(ReleaseAttributes::columns(
            ChannelInput::from($data['channel'] ?? null) ?? ReleaseChannel::Stable,
            array_filter((array) ($data['changelog'] ?? []), filled(...)),
        ))->save();

        return $record;
    }
}
