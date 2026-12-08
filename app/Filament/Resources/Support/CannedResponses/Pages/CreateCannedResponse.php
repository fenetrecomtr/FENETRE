<?php

namespace App\Filament\Resources\Support\CannedResponses\Pages;

use App\Enums\Support\CannedResponseScope;
use App\Filament\Resources\Support\CannedResponses\CannedResponseResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCannedResponse extends CreateRecord
{
    protected static string $resource = CannedResponseResource::class;

    /** Kişisel yanıt oluşturanın adına yazılır; paylaşılan yanıt yetkisi yoksa kapsam her durumda kişiseldir. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (! CannedResponseResource::canManageShared()) {
            $data['scope'] = CannedResponseScope::Personal->value;
        }

        $data['owner_id'] = $data['scope'] === CannedResponseScope::Personal->value ? auth()->id() : null;

        return $data;
    }
}
