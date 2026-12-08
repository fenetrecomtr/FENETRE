<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\Actions\UserActions;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

/** Kimlik alanları (ad, e-posta, dil) düzenlenir; rol, etkinlik durumu ve silme ayrı, korumalı eylemlerdir. */
class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            ActionGroup::make(UserActions::all()),
        ];
    }
}
