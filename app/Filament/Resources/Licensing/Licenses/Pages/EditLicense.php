<?php

namespace App\Filament\Resources\Licensing\Licenses\Pages;

use App\Filament\Actions\Licensing\ChannelInput;
use App\Filament\Resources\Licensing\Licenses\LicenseResource;
use App\Models\License;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditLicense extends EditRecord
{
    protected static string $resource = LicenseResource::class;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make()];
    }

    /** `update_channel` toplu atamaya kapalı sütundur; müşteri değiştirilemez. */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $channel = ChannelInput::from($data['update_channel'] ?? null);
        unset($data['update_channel'], $data['customer_id']);

        /** @var License $record */
        $record->fill($data);

        if ($channel !== null) {
            $record->forceFill(['update_channel' => $channel->value]);
        }

        $record->save();

        return $record;
    }
}
